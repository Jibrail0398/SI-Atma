@extends('layouts.app')

@section('title', 'Jadwal Instruktur')
@section('page_title', 'Kalender Jadwal Saya')
@section('page_subtitle', 'Daftar jadwal mengemudi yang ditugaskan kepada Anda lintas cabang (Hanya Lihat)')

@section('content')
    <x-schedule-calendar
        :dates="$dates"
        :anchor-date="$anchorDate"
        :prev-week-date="$prevWeekDate"
        :next-week-date="$nextWeekDate"
        :availability="$availability"
        :schedules-by-date-and-slot="$schedulesByDateAndSlot"
        :readonly="true"
        route-name="instructor.schedules.index"
    />
@endsection
