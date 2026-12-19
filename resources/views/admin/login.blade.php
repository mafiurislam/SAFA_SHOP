<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login - {{ store_setting('store_name', 'Safa Shop') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Red Hat Display', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #064e3b 0%, #019147 45%, #0ea5e9 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .adm-login-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
            max-width: 430px;
            width: 100%;
            overflow: hidden;
        }
        .adm-login-head {
            background: linear-gradient(135deg, #0b2e1e, #019147);
            color: #fff;
            padding: 28px 28px 22px;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="adm-login-card">
    <div class="adm-login-head">
        <div class="bg-white rounded-3 d-inline-block px-3 py-2 mb-3 shadow-sm">
            <img src="{{ store_setting('logo_path', '/images/store/safa_logo.jpg') }}" alt="Logo" style="height:40px;">
        </div>
        <h4 class="fw-bold mb-1">Admin Control Portal</h4>
        <div class="small text-white-50">Sign in to manage products, orders & integrations</div>
    </div>

    <div class="p-4 p-md-5">
        @if(session('success'))
            <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-bold small">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><span class="material-symbols-outlined" style="font-size:19px;">person</span></span>
                    <input type="text" name="username" value="{{ old('username') }}" class="form-control py-2" placeholder="Enter admin username" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><span class="material-symbols-outlined" style="font-size:19px;">lock</span></span>
                    <input type="password" name="password" class="form-control py-2" placeholder="Enter admin password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-success w-100 py-2 fw-bold fs-6 shadow-sm">
                Login to Dashboard
            </button>
        </form>
    </div>
</div>
</body>
</html>
