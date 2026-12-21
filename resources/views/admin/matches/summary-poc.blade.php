<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; font-src data:; style-src 'unsafe-inline'@if($printNonce); script-src 'nonce-{{ $printNonce }}'@endif">
<title>Match Summary{{ ($isDraft ?? true) ? ' (DRAFT)' : '' }}</title>
@if($font)
{{-- Ubuntu copyright and license retained with embedded font. --}}
<script type="text/plain" id="font-license">{!! str_replace('</', '<\/', e($fontLicense)) !!}</script>
@endif
<style>
/* Approved print-only reference exception: Ubuntu and original English column labels. */
@if($font)
@font-face { font-family: Ubuntu; src: url(data:font/ttf;base64,{{ $font }}) format('truetype'); font-weight: 100 900; }
@endif
@page { size: 612pt 792pt; margin: 0; }
* { box-sizing: border-box; }
body { margin: 0; color: black; background: white; font-family: Ubuntu, sans-serif; font-size: 9pt; line-height: 13.5pt; print-color-adjust: exact; }
.sheet { position:relative; left:28.5pt; width:537.75pt; padding-top:28.5pt; }
header { position:relative; min-height:78.75pt; padding:19.5pt 96pt 2pt; text-align:center; overflow-wrap:anywhere; border:.75pt solid gainsboro; border-bottom:0; }
header img { position:absolute; top:50%; transform:translateY(-50%); object-fit:contain; }
.league-logo { left:1.5pt; width:49.5pt; height:53pt; }
.sponsor-logo { right:1.5pt; width:90pt; height:18pt; }
h1 { margin:0 0 12.75pt; font-size:9pt; }
.draft { margin-top:5pt; font-size:7pt; line-height:10pt; }
.sheet-body { min-height:644.25pt; display:flex; flex-direction:column; }
table { border-collapse:collapse; table-layout:fixed; width:100%; }
th, td { border: .75pt solid black; padding:0 1.5pt; border-radius:0; font-weight:400; vertical-align:middle; text-align:center; overflow-wrap:anywhere; }
th { font-weight:700; }
.meta { flex:none; }
.meta .np { width:42pt; }
.meta .date { width:113.25pt; }
.meta .short .np { width:21pt; }
.meta .short .date { width:133.5pt; }
.meta tr { height:13.5pt; }
.meta th { line-height:12.75pt; }
.meta td { line-height:10.5pt; padding:1pt 1.5pt; }
.meta td:nth-child(4) { font-size:8pt; }
.meta td.np-long { font-size:6.5pt; line-height:7.5pt; }
.scoreboard { flex:none; margin-top:-.75pt; }
.scoreboard td { height:13.5pt; line-height:12.75pt; }
.scoreboard .team { font-size:11pt; font-weight:700; padding:2pt 5pt; text-wrap:balance; }
.scoreboard .score { font-size:24pt; font-weight:700; line-height:1; }
.period { font-weight:700; }
.rosters { flex:auto; display:flex; flex-direction:column; font-size:8pt; line-height:10.5pt; }
.roster-table { flex:auto; margin-top:-.75pt; }
.roster-table .events { font-size:7pt; line-height:9.75pt; padding:0 1pt; }
.roster-table th { height:12.75pt; }
.roster-table td { height:13.5pt; }
.roster-table .name { text-align:left; }
.legend { font-weight:700; font-size:9pt; line-height:12.75pt; word-spacing:.25pt; }
.staff { flex:none; margin-top:-.75pt; font-size:8pt; line-height:12.75pt; }
.staff td { height:12.75pt; line-height:12pt; }
.staff tr:first-child td { font-weight:700; }
.officials-title { flex:0 0 auto; margin-top:0; height:13.5pt; text-align:center; font-weight:700; border:.75pt solid black; font-size:9pt; line-height:13.5pt; }
.officials { flex:0 0 auto; font-size:8pt; line-height:11pt; }
.officials tr { break-inside:avoid; }
.officials td { text-align:left; }
.officials tr:nth-child(1) { height:35.25pt; }
.officials tr:nth-child(2) { height:34.5pt; }
.officials tr:nth-child(3) { height:12.75pt; }
.officials tr:nth-child(4) { height:23.25pt; }
#print-summary { margin: 1rem; min-height: 44px; padding: 0 1rem; cursor: pointer; }
@media print { #print-summary { display: none; } }
</style>
</head>
<body>
@if($printNonce)
  <button type="button" id="print-summary">Cetak atau simpan sebagai PDF</button>
  <script nonce="{{ $printNonce }}">
    document.getElementById('print-summary').addEventListener('click', () => window.print());
    window.addEventListener('load', () => window.print(), { once: true });
  </script>
@endif
@php
$teams = $data['teams'];
$positions = [21, 21.75, 111.75, 48, 21.75, 21, 23.25];
$playerCount = max(count($teams[0]['players']), count($teams[1]['players']));
$rows = max(17, $playerCount);
$starterCount = $data['starter_count'] ?? 11;
$matchNumber = (string) ($data['match_number'] ?? '');
$npClass = mb_strlen($matchNumber) > 12 ? 'np-long' : '';
@endphp
<main class="sheet">
<header>
    <img class="league-logo" alt="Logo liga" src="{{ $leagueLogo }}">
    <img class="sponsor-logo" alt="Logo sponsor" src="{{ $sponsorLogo }}">
    <h1>MATCH SUMMARY</h1>
    <div>{{ $data['competition'] }}</div>
    @if($isDraft ?? true)
        <div class="draft">{{ $data['draft_notice'] ?? 'DRAFT' }}</div>
    @endif
</header>
<div class="sheet-body">
<table class="meta">
    <colgroup class="{{ mb_strlen($matchNumber) <= 3 ? 'short' : '' }}">
        <col class="np"><col class="date"><col style="width:48pt"><col style="width:130.5pt">
        <col style="width:48pt"><col style="width:90pt"><col>
    </colgroup>
<tr>@foreach(['NP','Tgl & Kickoff','Durasi','Stadion','Cuaca','Temperatur','Penonton'] as $heading)<th>{{ $heading }}</th>@endforeach</tr>
<tr>@foreach(['match_number','date','duration','venue','weather','temperature','attendance'] as $key)<td @if($key === 'match_number' && $npClass !== '') class="{{ $npClass }}" @endif>{{ $data[$key] ?? '' }}</td>@endforeach</tr></table>
<table class="scoreboard" aria-label="Skor dan warna seragam">
    <colgroup>
        @foreach([63.75, 90.75, 48, 21.75, 87, 21.75, 48, 42, 69.75, 44.25] as $width)
            <col style="width:{{ $width }}pt">
        @endforeach
    </colgroup>
    @foreach(['Babak 1','Babak 2','Extra Time','Penalty'] as $index => $label)
        <tr>
            @if($loop->first)
                <td class="team" rowspan="4" colspan="2">{{ $teams[0]['name'] }}</td>
                <td class="score" rowspan="4">{{ $data['home_score'] }}</td>
            @endif
            <td class="period">{{ $data['periods'][$index][0] ?? '' }}</td>
            <td>{{ $label }}</td>
            <td class="period">{{ $data['periods'][$index][1] ?? '' }}</td>
            @if($loop->first)
                <td class="score" rowspan="4">{{ $data['away_score'] }}</td>
                <td class="team" rowspan="4" colspan="3">{{ $teams[1]['name'] }}</td>
            @endif
        </tr>
    @endforeach
    <tr>
        <td colspan="3">Jersey Color</td><td></td><td></td><td></td><td colspan="4">Jersey Color</td>
    </tr>
    <tr>
        <td>{{ $teams[0]['shirt'] }}</td><td>{{ $teams[0]['shorts'] }}</td><td>{{ $teams[0]['socks'] }}</td>
        <td></td><td></td><td></td>
        <td colspan="2">{{ $teams[1]['shirt'] }}</td><td>{{ $teams[1]['shorts'] }}</td><td>{{ $teams[1]['socks'] }}</td>
    </tr>
    <tr aria-hidden="true"><td colspan="10"></td></tr>
</table>
<div class="rosters">
<table class="roster-table" aria-label="Daftar pemain kedua tim"><colgroup>@foreach([0,1] as $side)@foreach($positions as $width)<col style="width:{{ $width }}pt">@endforeach @endforeach</colgroup>
<thead><tr>@foreach([0,1] as $side)@foreach(['NPG','Pos','Nama Pemain','Goal','Y','R','S'] as $label)<th scope="col">{{ $label }}</th>@endforeach @endforeach</tr></thead>
<tbody>
@for($index = 0; $index < $rows; $index++)
    @if($index === $starterCount && $index > 0 && $index < $playerCount)
        <tr aria-hidden="true"><td colspan="7"></td><td colspan="7"></td></tr>
    @endif
    <tr>
        @foreach($teams as $team)
            @php($player = $team['players'][$index] ?? [])
            <td>{{ $player['number'] ?? '' }}</td>
            <td>{{ $player['position'] ?? '' }}</td>
            <td class="name">{{ $player['name'] ?? '' }}@if(!empty($player['captain'])) <strong>(C)</strong> @endif</td>
            @foreach(['goals', 'yellow', 'red', 'substitutions'] as $event)
                <td class="events">{{ $player[$event] ?? '' }}</td>
            @endforeach
        @endforeach
    </tr>
@endfor
</tbody>
<tfoot><tr><td colspan="14" class="legend">Y = Yellow Card &nbsp;&nbsp; R = Red Card &nbsp;&nbsp; S = substitutes</td></tr></tfoot>
</table>
<table class="staff">
    <colgroup>@foreach($teams as $team)<col style="width:154.5pt"><col>@endforeach</colgroup>
    <tr>@foreach($teams as $team)<td>{{ $team['staff'][0]['role'] ?? 'Pelatih Kepala' }}</td><td>{{ $team['staff'][1]['role'] ?? 'Manager/Asisten/Official' }}</td>@endforeach</tr>
    <tr>@foreach($teams as $team)<td>{{ $team['staff'][0]['name'] ?? '' }}</td><td>{{ $team['staff'][1]['name'] ?? '' }}</td>@endforeach</tr>
</table>
<div class="officials-title">PERANGKAT PERTANDINGAN</div>
<table class="officials"><colgroup>@foreach([0,1] as $side)<col style="width:64.5pt"><col style="width:138.75pt"><col>@endforeach</colgroup>
@foreach([0,1,2,3] as $row)
    <tr>
        @foreach([$officials[$row], $officials[$row + 4]] as $official)
            <td>{{ $roleLabels[$official['role']] ?? $official['role'] }}</td>
            <td>{{ $official['name'] ?? '' }}</td>
            <td>{{ $official['organization'] ?? '' }}</td>
        @endforeach
    </tr>
@endforeach
</table>
</div>
</div>
</main>
</body>
</html>
