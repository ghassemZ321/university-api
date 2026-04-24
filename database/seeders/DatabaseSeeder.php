<?php

namespace Database\Seeders;

use App\Models\Niveau;
use App\Models\Semestre;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Niveaux
        $l1 = Niveau::create(['nom' => 'L1']);
        $l2 = Niveau::create(['nom' => 'L2']);
        $l3 = Niveau::create(['nom' => 'L3']);

        // Semestres
        Semestre::insert([
            ['nom' => 'S1', 'niveau_id' => $l1->id],
            ['nom' => 'S2', 'niveau_id' => $l1->id],
            ['nom' => 'S3', 'niveau_id' => $l2->id],
            ['nom' => 'S4', 'niveau_id' => $l2->id],
            ['nom' => 'S5', 'niveau_id' => $l3->id],
            ['nom' => 'S6', 'niveau_id' => $l3->id],
        ]);

        // Admin
        Utilisateur::create([
            'email'        => 'admin@iscae.mr',
            'mot_de_passe' => Hash::make('Admin@1234'),
            'role'         => 'admin',
            'statut'       => 'actif',
        ]);

        $this->command->info('Seeder terminé. Admin : admin@iscae.mr / Admin@1234');
    }
}