<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('DEMO_ADMIN_EMAIL', 'admin@ecoturismo.test');
        $userEmail = env('DEMO_USER_EMAIL', 'visitante@ecoturismo.test');
        $adminPassword = env('DEMO_ADMIN_PASSWORD') ?: Str::password(18);
        $userPassword = env('DEMO_USER_PASSWORD') ?: Str::password(18);
        $admin = User::firstOrCreate(['email' => $adminEmail], ['name' => 'Administración Raíz', 'role' => 'admin', 'password' => $adminPassword]);
        $visitor = User::firstOrCreate(['email' => $userEmail], ['name' => 'Visitante de prueba', 'role' => 'usuario', 'password' => $userPassword]);
        if (app()->environment('local')) {
            if ($admin->wasRecentlyCreated) {
                $this->command?->info("Administrador: $adminEmail / $adminPassword");
            }
            if ($visitor->wasRecentlyCreated) {
                $this->command?->info("Visitante: $userEmail / $userPassword");
            }
        }
        $categories = [];
        foreach (['Senderismo' => 'Caminos para reconectar con el bosque.', 'Hospedaje' => 'Una pausa entre árboles.', 'Camping' => 'Noches bajo las estrellas.', 'Recorridos guiados' => 'Descubre la naturaleza acompañado.', 'Actividades acuáticas' => 'Explora el agua con tranquilidad.', 'Paquetes familiares' => 'Experiencias para compartir.'] as $name => $description) {
            $categories[$name] = Categoria::firstOrCreate(['nombre' => $name], ['descripcion' => $description]);
        }
        $items = [
            ['Sendero del bosque', 'Senderismo', 280, '3 horas', 18, 'photo-1448375240586-882707db888b', 'Camina despacio. Escucha el bosque.', 'Recorre senderos entre árboles y descubre los pequeños detalles del paisaje con un guía. Una caminata de dificultad moderada para disfrutar sin prisa.', ['Guía de naturaleza', 'Acceso al sendero', 'Equipo de primeros auxilios']],
            ['Refugio entre pinos', 'Hospedaje', 1450, '1 noche', 8, 'photo-1449158743715-0a90ebb6d2d8', 'Despierta rodeado de verde.', 'Una estancia de descanso en una cabaña de madera. El precio de esta experiencia de demostración se calcula por persona y por noche.', ['Una noche de alojamiento', 'Desayuno', 'Acceso a áreas comunes']],
            ['Noche de estrellas', 'Camping', 420, '1 noche', 24, 'photo-1478131143081-fd1d4bb2a213', 'Apaga la rutina. Enciende la fogata.', 'Comparte una noche al aire libre en una zona delimitada para acampar. Lleva tu tienda y disfruta del silencio al caer el sol.', ['Espacio para acampar', 'Sanitarios', 'Zona común de fogata']],
            ['Ruta del agua', 'Actividades acuáticas', 390, '2 horas', 12, 'photo-1500530855697-b586d89ba3ee', 'Otra forma de seguir el camino.', 'Una experiencia junto al agua con acompañamiento y una breve introducción a las medidas de seguridad. Sujeta a condiciones del clima.', ['Acompañamiento', 'Equipo de seguridad', 'Charla de conservación']],
            ['Exploradores en familia', 'Paquetes familiares', 580, '5 horas', 20, 'photo-1472396961693-142e6e269027', 'Los mejores recuerdos se comparten.', 'Un día de actividades suaves para conocer el entorno en familia: caminata interpretativa, observación y un descanso para compartir alimentos.', ['Caminata guiada', 'Actividad de naturaleza', 'Comida del día']],
            ['El lenguaje del bosque', 'Recorridos guiados', 320, '2 horas', 10, 'photo-1473448912268-2022ce9509d8', 'Aprende a mirar de nuevo.', 'Un recorrido interpretativo para observar plantas y aves. No se garantiza el avistamiento de fauna; cada visita ofrece un encuentro diferente.', ['Guía interpretativo', 'Préstamo de binoculares', 'Material de observación']],
        ];
        foreach ($items as $i => [$title, $category, $price, $duration, $capacity, $photo, $description, $details, $includes]) {
            Servicio::firstOrCreate(['titulo' => $title], ['usuario_id' => $admin->id, 'categoria_id' => $categories[$category]->id, 'precio' => $price, 'duracion' => $duration, 'cupo' => $capacity, 'imagen' => "https://images.unsplash.com/$photo?auto=format&fit=crop&w=1400&q=85", 'descripcion' => $description, 'detalles' => $details, 'incluye' => $includes, 'es_destacado' => $i < 3, 'disponible' => true]);
        }
    }
}
