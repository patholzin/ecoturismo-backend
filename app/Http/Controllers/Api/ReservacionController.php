<?php

namespace App\Http\Controllers\Api;

use App\Models\Notificacion;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservacionController
{
    private const TRANSITIONS = ['pendiente' => ['pagado', 'cancelado'], 'pagado' => ['confirmado', 'reembolsado'], 'confirmado' => ['completado', 'reembolsado'], 'completado' => [], 'cancelado' => [], 'reembolsado' => []];

    private function rules(string $prefix = ''): array
    {
        return [$prefix.'servicio_id' => 'required|integer|exists:servicios,id', $prefix.'fecha_reservacion' => 'required|date_format:Y-m-d|after_or_equal:today', $prefix.'numero_personas' => 'required|integer|min:1|max:10000', $prefix.'metodo_pago' => 'required|in:efectivo,transferencia'];
    }

    private function createBooking(array $d, User $user): Reservacion
    {
        // Todos los procesos bloquean primero el servicio: serializa la revisión del cupo.
        $s = Servicio::whereKey($d['servicio_id'])->lockForUpdate()->firstOrFail();
        if (! $s->disponible) {
            throw ValidationException::withMessages(['servicio_id' => 'Este servicio no está disponible.']);
        }
        $occupied = Reservacion::withTrashed()->where('servicio_id', $s->id)->whereDate('fecha_reservacion', $d['fecha_reservacion'])->whereNotIn('estado', ['cancelado', 'reembolsado'])->sum('numero_personas');
        if ($occupied + $d['numero_personas'] > $s->cupo) {
            throw ValidationException::withMessages(['numero_personas' => 'No hay cupo suficiente para esa fecha. Lugares disponibles: '.max(0, $s->cupo - $occupied)]);
        }
        $ref = 'ECO-'.Str::upper((string) Str::ulid());
        $booking = Reservacion::create($d + ['usuario_id' => $user->id, 'precio_pagado' => number_format((int) round((float) $s->precio * 100) * $d['numero_personas'] / 100, 2, '.', ''), 'referencia_pago' => $ref, 'referencia_efectivo' => $d['metodo_pago'] === 'efectivo' ? $ref : null, 'estado' => 'pendiente']);
        $this->notify($booking, $user->id, 'Reservación recibida', 'Tu reservación está pendiente de pago. Conserva tu referencia.');

        return $booking->load('servicio.categoria');
    }

    private function notify(Reservacion $b, int $actor, string $title, string $message): void
    {
        Notificacion::create(['user_id' => $b->usuario_id, 'actor_id' => $actor, 'tipo' => 'reservacion', 'titulo' => $title, 'mensaje' => $message, 'data' => ['reservacion_id' => $b->id, 'estado' => $b->estado]]);
    }

    public function index(Request $r)
    {
        return Reservacion::with(['servicio.categoria', 'usuario:id,name,email', 'resena'])->when($r->user()->role !== 'admin' || ! $r->boolean('todas'), fn ($q) => $q->where('usuario_id', $r->user()->id))->latest()->paginate(20);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());

        return response()->json(DB::transaction(fn () => $this->createBooking($d, $r->user()), 3), 201);
    }

    public function storeMany(Request $r)
    {
        $d = $r->validate(['reservaciones' => 'required|array|min:1|max:10'] + $this->rules('reservaciones.*.'));
        $items = collect($d['reservaciones'])->sortBy('servicio_id');

        return response()->json(DB::transaction(fn () => $items->map(fn ($item) => $this->createBooking($item, $r->user()))->values(), 3), 201);
    }

    private function authorize(Request $r, Reservacion $b): void
    {
        abort_unless($r->user()->role === 'admin' || $b->usuario_id === $r->user()->id, 403);
    }

    public function show(Request $r, Reservacion $reservacion)
    {
        $this->authorize($r, $reservacion);

        return $reservacion->load('servicio.categoria', 'resena');
    }

    public function confirmar(Request $r, Reservacion $reservacion)
    {
        $this->authorize($r, $reservacion);
        abort_unless($r->user()->role === 'admin', 403, 'Solo un administrador puede confirmar el pago y la asistencia.');
        $r->merge(['estado' => 'confirmado']);

        return $this->updateEstado($r, $reservacion);
    }

    public function cancelar(Request $r, Reservacion $reservacion)
    {
        $this->authorize($r, $reservacion);
        $d = $r->validate(['motivo_cancelacion' => 'required|string|max:255']);

        return DB::transaction(function () use ($r, $reservacion, $d) {
            Servicio::whereKey($reservacion->servicio_id)->lockForUpdate()->firstOrFail();
            $b = Reservacion::whereKey($reservacion->id)->lockForUpdate()->firstOrFail();
            abort_unless($b->estado === 'pendiente', 422, 'Solo puedes cancelar reservaciones pendientes. Solicita al centro la devolución de pagos registrados.');
            $b->update($d + ['estado' => 'cancelado', 'cancelado_at' => now()]);
            $this->notify($b, $r->user()->id, 'Reservación cancelada', 'Tu reservación fue cancelada.');

            return $b;
        }, 3);
    }

    public function updateEstado(Request $r, Reservacion $reservacion)
    {
        $d = $r->validate(['estado' => 'required|in:pagado,confirmado,completado,cancelado,reembolsado', 'motivo_cancelacion' => 'required_if:estado,cancelado,reembolsado|nullable|string|max:255', 'referencia_reembolso' => 'required_if:estado,reembolsado|nullable|string|max:255']);

        return DB::transaction(function () use ($r, $reservacion, $d) {
            Servicio::whereKey($reservacion->servicio_id)->lockForUpdate()->firstOrFail();
            $b = Reservacion::whereKey($reservacion->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($d['estado'], self::TRANSITIONS[$b->estado] ?? []), 422, 'Ese cambio de estado no está permitido.');
            abort_if($d['estado'] === 'completado' && $b->fecha_reservacion->isFuture(), 422, 'La visita aún no ha ocurrido.');
            $timestamp = ['pagado' => 'pagado_at', 'confirmado' => 'confirmado_at', 'completado' => 'completado_at', 'cancelado' => 'cancelado_at', 'reembolsado' => 'cancelado_at'][$d['estado']];
            $b->update($d + [$timestamp => now()]);
            $this->notify($b, $r->user()->id, 'Estado de tu reservación', 'Tu reservación ahora está en estado: '.$b->estado.'.');

            return $b->load('servicio', 'usuario:id,name,email');
        }, 3);
    }

    public function destroy(Reservacion $reservacion)
    {
        abort_unless(in_array($reservacion->estado, ['cancelado', 'reembolsado']), 422, 'Solo se pueden archivar reservaciones canceladas o reembolsadas.');
        $reservacion->delete();

        return response()->noContent();
    }

    public function reporte()
    {
        $paid = Reservacion::withTrashed()->whereIn('estado', ['pagado', 'confirmado', 'completado']);

        return ['usuarios' => User::count(), 'servicios' => Servicio::count(), 'reservaciones' => Reservacion::count(), 'ingresos' => (clone $paid)->sum('precio_pagado'), 'pendientes' => Reservacion::where('estado', 'pendiente')->count(), 'por_estado' => Reservacion::select('estado', DB::raw('COUNT(*) as total'))->groupBy('estado')->get(), 'ventas' => (clone $paid)->with('servicio', 'usuario:id,name,email')->latest('pagado_at')->paginate(20)];
    }
}
