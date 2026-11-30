<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificado {{ $c['code'] }} · Tutorías UAGRM</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eef5; font-family: Georgia, 'Times New Roman', serif; color: #1c2b45; }
        .barra { font-family: Arial, sans-serif; max-width: 1123px; margin: 18px auto 0; padding: 0 16px; display: flex; gap: 10px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
        .valido { background: #e7f6ec; color: #1e6b3a; border: 1px solid #b9e3c6; border-radius: 8px; padding: 10px 14px; font-size: 14px; }
        .btn { background: #174ea6; color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font: 700 14px Arial, sans-serif; cursor: pointer; text-decoration: none; }
        .btn.sec { background: #fff; color: #243047; border: 1px solid #c5d1e0; }
        .hoja { width: 297mm; height: 210mm; max-width: 100%; margin: 16px auto 30px; background: #fff; position: relative; box-shadow: 0 10px 40px rgba(20, 40, 80, .18); overflow: hidden; }
        .marco { position: absolute; inset: 10mm; border: 3px solid #174ea6; }
        .marco::before { content: ""; position: absolute; inset: 4mm; border: 1px solid #c9a227; }
        .contenido { position: absolute; inset: 18mm 24mm; display: flex; flex-direction: column; align-items: center; text-align: center; }
        .logo { margin-bottom: 6mm; }
        .titulo { font-size: 34px; letter-spacing: 6px; color: #174ea6; margin: 0; font-weight: 700; }
        .subtitulo { font-size: 15px; letter-spacing: 3px; color: #c9a227; margin: 2mm 0 8mm; text-transform: uppercase; font-family: Arial, sans-serif; font-weight: 700; }
        .texto { font-size: 17px; margin: 0; color: #3a4a60; }
        .nombre { font-size: 38px; margin: 4mm 0 3mm; font-style: italic; color: #142b4a; border-bottom: 1px solid #c5d1e0; padding: 0 12mm 2mm; }
        .curso { font-size: 24px; margin: 3mm 0 2mm; font-weight: 700; color: #142b4a; }
        .detalle { font-size: 14.5px; color: #52657e; margin: 0; line-height: 1.6; font-family: Arial, sans-serif; }
        .pie { margin-top: auto; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; font-family: Arial, sans-serif; }
        .firma { width: 70mm; text-align: center; font-size: 13px; color: #3a4a60; }
        .firma .linea { border-top: 1px solid #1c2b45; margin-bottom: 2mm; }
        .codigo { text-align: right; font-size: 11.5px; color: #52657e; line-height: 1.5; max-width: 95mm; }
        .codigo strong { font-size: 14px; color: #142b4a; letter-spacing: 1px; }
        @media print {
            body { background: #fff; }
            .barra { display: none !important; }
            .hoja { margin: 0; box-shadow: none; width: 297mm; height: 210mm; }
        }
        @media (max-width: 900px) { .hoja { transform-origin: top left; } }
    </style>
</head>
<body>
    @php
        $fmt = fn (?string $f) => $f ? \Illuminate\Support\Carbon::parse($f)->locale('es')->translatedFormat('d \d\e F \d\e Y') : null;
    @endphp

    <div class="barra">
        <div class="valido">✓ Certificado auténtico emitido por el Sistema de Tutorías UAGRM · Código <strong>{{ $c['code'] }}</strong></div>
        <div style="display:flex;gap:8px;">
            @auth <a class="btn sec" href="{{ route('estudiante.inscripciones') }}">← Mis inscripciones</a> @endauth
            <button class="btn" type="button" onclick="window.print()">Descargar PDF / Imprimir</button>
        </div>
    </div>

    <div class="hoja">
        <div class="marco"></div>
        <div class="contenido">
            <div class="logo"><x-logo tema="claro" tamano="lg" /></div>
            <h1 class="titulo">CERTIFICADO</h1>
            <div class="subtitulo">de participación</div>

            <p class="texto">Se certifica que</p>
            <div class="nombre">{{ $c['studentName'] }}</div>
            <p class="texto">participó y completó satisfactoriamente la tutoría</p>
            <div class="curso">«{{ $c['courseTitle'] }}»</div>
            <p class="detalle">
                @if ($c['category']) Área: {{ $c['category'] }} · @endif
                @if ($c['modality']) Modalidad {{ mb_strtolower($c['modality']) }} · @endif
                {{ $c['topics'] }} tema(s)
                @if ($c['startDate'])
                    <br>Del {{ $fmt($c['startDate']) }} al {{ $fmt($c['endDate']) }}
                @endif
            </p>

            <div class="pie">
                <div class="firma">
                    <div class="linea"></div>
                    {{ $c['tutorName'] }}<br><span style="color:#8492a6;">Tutor</span>
                </div>
                <div class="codigo">
                    Emitido el {{ $fmt($c['issuedAt']) }}<br>
                    Código de verificación: <strong>{{ $c['code'] }}</strong><br>
                    Verifícalo en: {{ $urlVerificacion }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
