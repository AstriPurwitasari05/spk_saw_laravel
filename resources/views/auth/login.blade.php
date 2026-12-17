<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | SPK SAW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <h2>Selamat Datang</h2>

        <form action="{{ route('login.process') }}" method="POST">
            @csrf

            <div class="mb-3">
                <input type="text" name="username" value="{{ old('username') }}"
                       class="form-control @error('username') is-invalid @enderror"
                       placeholder="Username" autofocus>
                @error('username')
                    <div class="invalid-feedback ps-3">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3 input-password">
                <input type="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Password">
                <button type="button" class="toggle-password" aria-label="Tampilkan password">
                    <i class="fa-solid fa-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback ps-3">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-login">LOGIN</button>
        </form>
    </div>
</div>

<script src="{{ asset('js/toggle-password.js') }}"></script>
</body>
</html>