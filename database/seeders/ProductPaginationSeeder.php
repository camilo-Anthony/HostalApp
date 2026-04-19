<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductPaginationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Coca Cola 500ml', 3.50, 'bebidas', 50],
            ['Inca Kola 500ml', 3.50, 'bebidas', 40],
            ['Agua San Luis 600ml', 2.00, 'bebidas', 60],
            ['Sprite 500ml', 3.50, 'bebidas', 35],
            ['Fanta 500ml', 3.50, 'bebidas', 30],
            ['Gatorade 500ml', 5.00, 'bebidas', 25],
            ['Cerveza Cusqueña', 7.00, 'bebidas', 40],
            ['Cerveza Pilsen', 6.50, 'bebidas', 45],
            ['Red Bull', 12.00, 'bebidas', 15],
            ['Jugo Pulp 1L', 4.50, 'bebidas', 20],
            ['Papas Lays Classic', 4.00, 'snacks', 30],
            ['Doritos Nacho', 4.50, 'snacks', 25],
            ['Galletas Oreo', 3.00, 'snacks', 35],
            ['Chocolate Sublime', 2.50, 'snacks', 40],
            ['Chiclets Adams', 1.00, 'snacks', 50],
            ['Mani Salado', 3.00, 'snacks', 20],
            ['Chifles', 2.50, 'snacks', 30],
            ['Wafer Costa', 2.00, 'snacks', 25],
            ['Galleta Soda', 1.50, 'snacks', 45],
            ['Barra de cereal', 3.50, 'snacks', 20],
            ['Jabon Dove', 4.00, 'higiene', 30],
            ['Shampoo Sachet', 2.00, 'higiene', 50],
            ['Pasta Dental', 5.00, 'higiene', 25],
            ['Cepillo Dental', 3.00, 'higiene', 20],
            ['Desodorante Sachet', 2.50, 'higiene', 35],
            ['Toalla Higienica', 3.00, 'higiene', 30],
            ['Papel Higienico x4', 6.00, 'higiene', 40],
            ['Alcohol en gel', 4.50, 'higiene', 25],
            ['Peine descartable', 1.50, 'higiene', 15],
            ['Rasuradora', 3.50, 'higiene', 20],
            ['Detergente Ace 500g', 5.50, 'limpieza', 20],
            ['Lejia Clorox 1L', 4.00, 'limpieza', 15],
            ['Ambientador Spray', 8.00, 'limpieza', 10],
            ['Escoba', 12.00, 'limpieza', 5],
            ['Trapeador', 10.00, 'limpieza', 5],
            ['Bolsa de basura x10', 3.00, 'limpieza', 25],
            ['Guantes de latex', 4.00, 'limpieza', 15],
            ['Esponja multiuso', 2.00, 'limpieza', 20],
            ['Limpiavidrios', 6.00, 'limpieza', 10],
            ['Insecticida Raid', 9.00, 'limpieza', 8],
            ['Sandwich Mixto', 5.00, 'comida', 10],
            ['Empanada de carne', 4.00, 'comida', 15],
            ['Pan con pollo', 6.00, 'comida', 10],
            ['Ensalada de frutas', 7.00, 'comida', 8],
            ['Cafe instantaneo', 2.00, 'comida', 30],
            ['Te filtrante', 1.50, 'comida', 40],
            ['Leche Gloria sachet', 2.00, 'comida', 25],
            ['Azucar x20 sobres', 3.00, 'comida', 20],
            ['Galleta de agua', 1.00, 'comida', 35],
            ['Cup Noodles', 4.50, 'comida', 20],
        ];

        foreach ($items as $item) {
            Product::create([
                'name' => $item[0],
                'price' => $item[1],
                'category' => $item[2],
                'stock' => $item[3],
                'is_active' => true,
            ]);
        }

        echo count($items) . " productos creados.\n";
    }
}
