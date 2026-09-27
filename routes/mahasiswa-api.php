<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post(
    '/kelas/daftar',
    [App\Http\Controllers\Api\KelasController::class, 'daftarKelas']
)->middleware('auth:sanctum');

Route::get(
    '/krs/status',
    [App\Http\Controllers\Api\KrsSyncController::class, 'status'],
)->middleware('auth:sanctum');

Route::post(
    '/krs/sinkron',
    App\Http\Controllers\Api\KrsSyncController::class,
)->middleware('auth:sanctum');

Route::get(
    '/kelas/tersedia',
    [App\Http\Controllers\Api\KelasController::class, 'kelasTersedia']
)->middleware('auth:sanctum');

Route::post(
    '/kelas/{kelasId}/daftar',
    [App\Http\Controllers\Api\KelasController::class, 'daftarKelasById']
)->middleware('auth:sanctum');

Route::get(
    '/kelas/mahasiswa/',
    [App\Http\Controllers\Api\KelasController::class, 'kelasByMahasiswa']
)->middleware('auth:sanctum');

Route::get(
    '/sesi-absensi/aktif',
    [App\Http\Controllers\Api\AbsensiController::class, 'sesiAbsensiAktif']
)->middleware('auth:sanctum');

Route::post(
    '/sesi-absensi/hadir',
    [App\Http\Controllers\Api\AbsensiController::class, 'absensi']
)->middleware('auth:sanctum');

Route::get(
    '/sesi-absensi/{jadwalId}/riwayat',
    [App\Http\Controllers\Api\AbsensiController::class, 'riwayatAbsensi']
)->middleware('auth:sanctum');

Route::post(
    'kelas/{kelasId}/sesi-absensi/{sesiId}/pengajuan-izin-sakit',
    [App\Http\Controllers\Api\AbsensiController::class, 'ajukanIzinSakit']
)->middleware('auth:sanctum');
