<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LogisticsController extends Controller
{
    /**
     * Calculate logistics & safety packing checklist for hiking trips.
     */
    public function calculate(Request $request)
    {
        $days = (int) $request->query('days', 2);
        $members = (int) $request->query('members', 4);

        if ($days < 1) $days = 1;
        if ($members < 1) $members = 1;

        // Calculations
        $waterLiters = round($days * $members * 2.5, 1);
        $gasCanisters = (int) ceil(($members / 2) * $days);
        $tentsCount = (int) ceil($members / 4);
        $trashBags = (int) ceil($members / 2);
        $totalMeals = $days * 3 * $members;
        $portableStoves = (int) ceil($tentsCount);

        $checklist = [
            [
                'category' => 'LOGISTIK UTAMA',
                'items' => [
                    ['name' => "Air Minum Bersih ($waterLiters Liter)", 'recommended' => "$waterLiters L", 'is_mandatory' => true],
                    ['name' => "Tabung Gas Portable ($gasCanisters Kaleng)", 'recommended' => "$gasCanisters Kaleng", 'is_mandatory' => true],
                    ['name' => "Kompor Lapangan / Portable ($portableStoves Unit)", 'recommended' => "$portableStoves Unit", 'is_mandatory' => true],
                    ['name' => "Ransum Makanan ($totalMeals Porsi Makanan)", 'recommended' => "$totalMeals Porsi", 'is_mandatory' => true],
                    ['name' => "Kantong Sampah / Trash Bag ($trashBags Pcs)", 'recommended' => "$trashBags Pcs", 'is_mandatory' => true],
                ],
            ],
            [
                'category' => 'PERLENGKAPAN PERLINDUNGAN & WAJIB SIMAKSI',
                'items' => [
                    ['name' => "Tenda Camping Kapasitas 4 ($tentsCount Tenda)", 'recommended' => "$tentsCount Unit", 'is_mandatory' => true],
                    ['name' => "Matras Cacing / Alumunium ($members Pcs)", 'recommended' => "$members Pcs (1/orang)", 'is_mandatory' => true],
                    ['name' => "Sleeping Bag Warm Rating 5-10°C ($members Pcs)", 'recommended' => "$members Pcs (1/orang)", 'is_mandatory' => true],
                    ['name' => "Jas Hujan / Ponco ($members Pcs)", 'recommended' => "$members Pcs (1/orang)", 'is_mandatory' => true],
                    ['name' => "Senter Kepala / Headlamp + Baterai Cadangan", 'recommended' => "$members Pcs", 'is_mandatory' => true],
                    ['name' => "Kotak P3K (Betadine, Perban, Obat Hipotermia)", 'recommended' => "1 Set Rombongan", 'is_mandatory' => true],
                ],
            ],
            [
                'category' => 'PERALATAN PENDUKUNG',
                'items' => [
                    ['name' => "Powerbank (Minimal 10.000 mAh)", 'recommended' => "1 Pcs / 2 orang", 'is_mandatory' => false],
                    ['name' => "Trekking Pole / Tongkat Pendaki", 'recommended' => "1-2 Pcs / orang", 'is_mandatory' => false],
                    ['name' => "Pakaian Hangat Cadangan (Jaket Down/Fleece)", 'recommended' => "1 Set / orang", 'is_mandatory' => true],
                    ['name' => "Sepatu Pendaki Sol Grip Bergerigi", 'recommended' => "Wajib dipakai", 'is_mandatory' => true],
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'days' => $days,
                'members' => $members,
                'summary' => [
                    'water_liters' => $waterLiters,
                    'gas_canisters' => $gasCanisters,
                    'tents_count' => $tentsCount,
                    'trash_bags' => $trashBags,
                    'total_meals' => $totalMeals,
                ],
                'checklist' => $checklist,
            ],
        ]);
    }
}
