<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @font-face { font-family: Roboto; font-style: normal; font-weight: normal; src: url("{{ $fontPath }}") format("truetype"); }
        @page { margin: 0; }
        body { margin: 0; }
        img { display: block; width: 618pt; height: 799.6pt; }
    </style>
</head>
<body>
    <img src="data:image/png;base64,{{ $template }}" alt="">
</body>
</html>
