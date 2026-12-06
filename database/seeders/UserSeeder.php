<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $users = [
            [
                'name' => 'German Cotrina Valles',
                'email' => 'gcotrinav@neumotar.com',
                'biografia' => 'Egresado de la Escuela Profesional de Ingeniería de Sistemas e Informática de la UNSM-T, especializado en programación, bases de datos.',
                'specialty' => 1,
                'username' => 'gcotrinav',
                'avatar' => 'users/293991865_119906427421946_6742039180476277065_n.jpg',
            ],
            [
                'name' => 'Wilter Aro Cotrina',
                'email' => 'waroc@neumotar.com',
                'biografia' => 'Egresado de la Escuela Latinoamericana de Medicina (CUBA) el 2011 y formado como Médico Neumólogo en la Universidad Nacional Mayor de San Marcos, realizando prácticas médicas especializadas en el Hospital Nacional Edgardo Rebagliati Martins.',
                'specialty' => 2,
                'username' => 'waroc',
                'avatar' => 'users/logo-neumotar-2025.png',
            ],
            [
                'name' => 'Beky Bardales Perez',
                'email' => 'bbardalesp@neumotar.com',
                'biografia' => null,
                'specialty' => 3,
                'username' => 'bbardalesp',
                'avatar' => 'users/687.jpg',
            ],
            [
                'name' => 'Geydith Daniela Chávez Espinoza',
                'email' => 'gdanielachveze@neumotar.com',
                'biografia' => null,
                'specialty' => 3,
                'username' => 'gdanielachveze',
                'avatar' => 'users/daniela.jpg',
            ],
        ];

        foreach ($users as $item) {
            $password = $this->randomPassword();
            User::create($item + ['password' => Hash::make($password)]);
            $this->command?->warn("Usuario {$item['email']}  contraseña inicial: {$password}");
        }

        $this->command?->warn('Contraseñas generadas al azar: se muestran solo esta vez. Entrégalas por un canal seguro y pide cambiarlas.');
    }

    /**
     * Random initial password; replaces the former shared default "123456789".
     */
    public function randomPassword(): string
    {
        return Str::password(16, symbols: false);
    }
}
