<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class RankingController extends Controller
{
    /**
     * Tab Ranking di Space BUKAN halaman sendiri: ia panel Perhitungan
     * yang sama, di-scroll ke kartu ranking. Di sini sama: render view
     * perhitungan yang sama (ranking + detailData + heatmap + chart)
     * dengan flag autoScrollRanking, supaya tidak ada blade kedua yang
     * bisa drift dari Perhitungan.
     */
    public function index(): View
    {
        $data = (new PerhitunganController)->indexData();
        $data['autoScrollRanking'] = true;

        return view('perhitungan.index', $data);
    }
}
