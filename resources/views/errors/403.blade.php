<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | Lowkey Decoration</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7f5ef;
            color: #30251f;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .err-card {
            max-width: 520px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e6ddd3;
            border-radius: 20px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 12px 30px rgba(48, 37, 31, 0.06);
        }
        .err-code {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #85602e;
            background: #f5ebd9;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
        h1 {
            margin: 0 0 12px;
            font-family: Georgia, serif;
            color: #244438;
            font-size: 28px;
        }
        p {
            margin: 0 0 26px;
            color: #766c62;
            font-size: 14.5px;
            line-height: 1.65;
        }
        .err-btn {
            display: inline-block;
            padding: 12px 22px;
            background: #244438;
            color: #ffffff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
        }
        .err-btn:hover {
            background: #193329;
        }
    </style>
</head>
<body>
    <div class="err-card">
        <span class="err-code">ERROR 403 • AKSES TERBATAS</span>
        <h1>Anda Tidak Memiliki Akses</h1>
        <p>{{ $exception->getMessage() ?: 'Halaman ini hanya dapat diakses oleh role yang berwenang. Silakan kembali ke halaman utama atau masuk dengan akun yang sesuai.' }}</p>
        <a href="{{ url('/') }}" class="err-btn">← Kembali ke Beranda</a>
    </div>
</body>
</html>
