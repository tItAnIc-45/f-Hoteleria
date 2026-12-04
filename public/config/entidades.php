<?php
// Definición de los CRUD del panel (estancias, habitaciones, experiencias).
// Para agregar un campo nuevo basta con añadirlo aquí y en la tabla.
return [
    'estancias' => [
        'tabla' => 'estancias', 'titulo' => 'Estancias', 'singular' => 'estancia',
        'lista_sql' => 'SELECT id, nombre, ubicacion, precio_noche, capacidad, activa FROM estancias ORDER BY id',
        'lista_cols' => ['id' => 'ID', 'nombre' => 'Nombre', 'ubicacion' => 'Ubicación', 'precio_noche' => 'US$ / noche', 'capacidad' => 'Capacidad', 'activa' => 'Activa'],
        'campos' => [
            ['name' => 'nombre',       'label' => 'Nombre',            'tipo' => 'text',     'req' => true, 'max' => 100],
            ['name' => 'ubicacion',    'label' => 'Ubicación',         'tipo' => 'text',     'req' => true, 'max' => 150],
            ['name' => 'descripcion',  'label' => 'Descripción',       'tipo' => 'textarea', 'max' => 1000],
            ['name' => 'precio_noche', 'label' => 'Precio por noche (US$)', 'tipo' => 'number', 'req' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'capacidad',    'label' => 'Capacidad (huéspedes)',  'tipo' => 'number', 'req' => true, 'min' => 1, 'step' => '1', 'def' => 4],
            ['name' => 'imagen',       'label' => 'Imagen (nombre en img/, sin .webp)', 'tipo' => 'text', 'max' => 60],
            ['name' => 'activa',       'label' => 'Activa (visible y reservable)', 'tipo' => 'checkbox', 'def' => 1],
        ],
    ],
    'habitaciones' => [
        'tabla' => 'habitaciones', 'titulo' => 'Habitaciones', 'singular' => 'habitación',
        'lista_sql' => 'SELECT h.id, e.nombre AS estancia, h.nombre, h.m2, h.cama, h.capacidad, h.precio_noche, h.activa FROM habitaciones h JOIN estancias e ON e.id = h.estancia_id ORDER BY h.estancia_id, h.id',
        'lista_cols' => ['id' => 'ID', 'estancia' => 'Estancia', 'nombre' => 'Nombre', 'm2' => 'm²', 'cama' => 'Cama', 'capacidad' => 'Pers.', 'precio_noche' => 'US$ / noche', 'activa' => 'Activa'],
        'campos' => [
            ['name' => 'estancia_id',  'label' => 'Estancia',    'tipo' => 'select', 'req' => true, 'sql' => 'SELECT id, nombre FROM estancias ORDER BY nombre'],
            ['name' => 'nombre',       'label' => 'Nombre',      'tipo' => 'text',     'req' => true, 'max' => 100],
            ['name' => 'descripcion',  'label' => 'Descripción', 'tipo' => 'textarea', 'max' => 1000],
            ['name' => 'm2',           'label' => 'Superficie (m²)', 'tipo' => 'number', 'min' => 1, 'step' => '1'],
            ['name' => 'cama',         'label' => 'Cama',        'tipo' => 'text', 'max' => 60],
            ['name' => 'capacidad',    'label' => 'Capacidad (personas)', 'tipo' => 'number', 'req' => true, 'min' => 1, 'step' => '1', 'def' => 2],
            ['name' => 'precio_noche', 'label' => 'Precio por noche (US$)', 'tipo' => 'number', 'req' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'imagen',       'label' => 'Imagen (nombre en img/, sin .webp)', 'tipo' => 'text', 'max' => 60],
            ['name' => 'activa',       'label' => 'Activa',      'tipo' => 'checkbox', 'def' => 1],
        ],
    ],
    'experiencias' => [
        'tabla' => 'experiencias', 'titulo' => 'Experiencias', 'singular' => 'experiencia',
        'lista_sql' => 'SELECT id, nombre, precio_persona, activa FROM experiencias ORDER BY id',
        'lista_cols' => ['id' => 'ID', 'nombre' => 'Nombre', 'precio_persona' => 'US$ / persona', 'activa' => 'Activa'],
        'campos' => [
            ['name' => 'nombre',         'label' => 'Nombre', 'tipo' => 'text', 'req' => true, 'max' => 100],
            ['name' => 'precio_persona', 'label' => 'Precio por persona (US$)', 'tipo' => 'number', 'req' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'activa',         'label' => 'Activa', 'tipo' => 'checkbox', 'def' => 1],
        ],
    ],
];
