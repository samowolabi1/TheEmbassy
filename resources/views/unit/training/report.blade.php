@extends('layouts.unit', ['title' => 'Attendance report', 'active' => 'training-report'])

@section('content')
    <header class="page-head">
        <div class="stack" style="gap: 4px">
            <h1>Attendance report</h1>
            <span class="page-head__sub">An Excel workbook of every class that met in the dates you choose: the sessions held and how many came, each student's attendance, and the results recorded.</span>
        </div>
    </header>

    <section class="box">
        <form method="GET" action="{{ route('unit.training.report', $unit) }}" class="form">
            <input type="hidden" name="download" value="1">
            <div class="form-row">
                <label class="field">From <input type="date" name="from" value="{{ $from }}" required></label>
                <label class="field">To <input type="date" name="to" value="{{ $to }}" required></label>
            </div>
            <div><button type="submit" class="btn btn--gold">Download (Excel)</button></div>
        </form>
        <p class="box__note">For a single class, open it and press "Attendance" to see its register as a grid.</p>
    </section>
@endsection
