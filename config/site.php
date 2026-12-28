<?php

/*
|--------------------------------------------------------------------------
| Sitio web público
|--------------------------------------------------------------------------
|
| Datos del consultorio que no están en la tabla "empresa". El nombre, la
| dirección, el teléfono y el WhatsApp se editan en el módulo Empresa.
|
*/

return [
    'city' => 'Tarapoto',
    'region' => 'San Martín',
    'country' => 'PE',

    // schema: días en el formato de schema.org/OpeningHoursSpecification
    'hours' => [
        ['days' => 'Lunes a viernes', 'label' => '2:00 p. m. a 7:00 p. m.', 'schema' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '14:00', 'closes' => '19:00'],
        ['days' => 'Sábado', 'label' => '3:00 p. m. a 5:00 p. m.', 'schema' => ['Saturday'], 'opens' => '15:00', 'closes' => '17:00'],
        ['days' => 'Domingo', 'label' => 'Cerrado', 'schema' => [], 'opens' => null, 'closes' => null],
    ],

    'social' => [
        'facebook' => 'https://www.facebook.com/neumologotarapoto',
    ],

    // Publicación con el contenido de "Nosotros" y tipo de publicación de los servicios
    'about_post_id' => 21,
    'service_type_id' => 2,

    // Días hacia adelante que se pueden solicitar desde la web
    'booking_max_days' => 90,
];
