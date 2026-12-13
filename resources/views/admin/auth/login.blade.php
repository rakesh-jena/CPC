
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Sign In | CPC Leadership Directory</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --navy: #101d32;
            --navy-light: #192b45;
            --red: #bd3038;
            --red-dark: #a9232c;
            --ink: #182235;
            --muted: #758093;
            --line: #e5e8ee;
            --surface: #ffffff;
            --background: #f6f7f9;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
            background: var(--background);
            color: var(--ink);
        }

        .login-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
        }

        /* LEFT PANEL */

        .identity-panel {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 58px 8%;
            color: #fff;
            background:
                radial-gradient(
                    circle at 85% 20%,
                    rgba(189, 48, 56, .20),
                    transparent 32%
                ),
                linear-gradient(145deg, #101d32, #172b47 75%, #101d32);
        }

        .identity-panel::before {
            content: "";
            position: absolute;
            width: 620px;
            height: 620px;
            right: -330px;
            bottom: -220px;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 50%;
            box-shadow:
                0 0 0 65px rgba(255,255,255,.025),
                0 0 0 130px rgba(255,255,255,.02),
                0 0 0 195px rgba(255,255,255,.015);
        }

        .identity-content,
        .identity-footer,
        .brand {
            position: relative;
            z-index: 1;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: #fff;
        }

        .brand-mark {
            width: 47px;
            height: 47px;
            display: grid;
            place-items: center;
            background: var(--red);
            color: white;
            font-family: 'Manrope', sans-serif;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand-name {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .brand-name strong {
            font-family: 'Manrope', sans-serif;
            font-size: 16px;
            letter-spacing: .02em;
        }

        .brand-name span {
            color: #aab6c7;
            font-size: 10px;
            letter-spacing: .17em;
            text-transform: uppercase;
        }

        .identity-content {
            max-width: 590px;
            margin: 70px 0;
        }

        .eyebrow {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 27px;
            color: #e5a5a8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 32px;
            height: 2px;
            background: var(--red);
        }

        .identity-content h1 {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            font-size: clamp(38px, 4.5vw, 62px);
            line-height: 1.12;
            font-weight: 700;
            letter-spacing: -.045em;
        }

        .identity-content h1 span {
            color: #e68b90;
        }

        .identity-content p {
            max-width: 470px;
            margin: 26px 0 0;
            color: #bdc8d7;
            font-size: 16px;
            line-height: 1.9;
        }

        .identity-divider {
            width: 55px;
            height: 3px;
            margin: 37px 0;
            background: var(--red);
        }

        .identity-note {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            color: #c2ccda;
            font-size: 13px;
            line-height: 1.7;
        }

        .identity-note i {
            color: #e68b90;
            font-size: 18px;
        }

        .identity-footer {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            color: #8f9eb2;
            font-size: 11px;
            letter-spacing: .04em;
        }

        /* RIGHT PANEL */

        .form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 55px 9%;
            background: #fff;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
        }

        .mobile-brand {
            display: none;
        }

        .form-kicker {
            margin-bottom: 13px;
            color: var(--red);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .login-card h2 {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            font-size: 35px;
            font-weight: 800;
            letter-spacing: -.04em;
            color: var(--navy);
        }

        .form-description {
            margin: 12px 0 35px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .alert-error {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 13px 15px;
            margin-bottom: 24px;
            border: 1px solid #f1c9cc;
            background: #fff5f5;
            color: #a9232c;
            font-size: 13px;
            line-height: 1.6;
        }

        .alert-error i {
            font-size: 16px;
            margin-top: 1px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #29364b;
            font-size: 13px;
            font-weight: 700;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap > i {
            position: absolute;
            top: 50%;
            left: 16px;
            transform: translateY(-50%);
            color: #8993a3;
            font-size: 17px;
        }

        .form-control {
            width: 100%;
            height: 53px;
            padding: 0 46px;
            border: 1px solid var(--line);
            border-radius: 5px;
            outline: none;
            background: #fff;
            color: var(--ink);
            font-family: inherit;
            font-size: 14px;
            transition: .2s ease;
        }

        .form-control::placeholder {
            color: #aab1bd;
        }

        .form-control:focus {
            border-color: var(--red);
            box-shadow: 0 0 0 3px rgba(189,48,56,.09);
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            border: 0;
            padding: 5px;
            background: none;
            color: #8993a3;
            cursor: pointer;
            font-size: 17px;
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 2px 0 27px;
        }

        .remember-option {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #667085;
            font-size: 13px;
            cursor: pointer;
        }

        .remember-option input {
            width: 16px;
            height: 16px;
            accent-color: var(--red);
        }

        .submit-button {
            width: 100%;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            border: 0;
            border-radius: 5px;
            background: var(--red);
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s ease;
        }

        .submit-button:hover {
            background: var(--red-dark);
            transform: translateY(-1px);
            box-shadow: 0 7px 18px rgba(189,48,56,.2);
        }

        .submit-button i {
            font-size: 16px;
        }

        .security-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 28px;
            color: #929baa;
            font-size: 11px;
        }

        .security-note i {
            color: #52866b;
            font-size: 14px;
        }

        .form-bottom {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #edf0f3;
            color: #9aa3b1;
            font-size: 11px;
            line-height: 1.8;
            text-align: center;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .login-shell {
                grid-template-columns: 1fr;
            }

            .identity-panel {
                min-height: 300px;
                padding: 30px 7%;
            }

            .identity-content {
                margin: 45px 0 30px;
            }

            .identity-content h1 {
                font-size: 39px;
            }

            .identity-content p {
                margin-top: 15px;
                font-size: 14px;
            }

            .identity-divider,
            .identity-note {
                display: none;
            }

            .identity-footer {
                margin-top: 20px;
            }

            .form-panel {
                padding: 55px 7%;
            }
        }

        @media (max-width: 480px) {
            .identity-panel {
                min-height: 250px;
            }

            .identity-content {
                margin: 35px 0 15px;
            }

            .identity-content h1 {
                font-size: 32px;
            }

            .identity-content p {
                font-size: 13px;
            }

            .identity-footer {
                font-size: 10px;
            }

            .form-panel {
                padding: 42px 24px;
            }

            .login-card h2 {
                font-size: 30px;
            }
        }
    </style>
</head>

<body>

<div class="login-shell">

    <!-- LEFT: CPC IDENTITY -->
    <section class="identity-panel">

        <a href="{{ url('/') }}" class="brand">
            <div class="brand-mark">CPC</div>

            <div class="brand-name">
                <strong>CPC Leadership</strong>
                <span>Research Directory</span>
            </div>
        </a>

        <div class="identity-content">

            <div class="eyebrow">
                Leadership Research Platform
            </div>

            <h1>
                Understanding<br>
                China's <span>Political</span><br>
                Leadership.
            </h1>

            <p>
                A research database documenting China's provincial
                leadership, political careers, institutional affiliations
                and networks of influence.
            </p>

            <div class="identity-divider"></div>

            <div class="identity-note">
                <i class="bi bi-shield-lock"></i>
                <span>
                    Restricted administrative access.
                    Authorised researchers and administrators only.
                </span>
            </div>

        </div>

        <div class="identity-footer">
            <span>CPC LEADERSHIP DIRECTORY</span>
            <span>RESEARCH &amp; ANALYSIS</span>
        </div>

    </section>


    <!-- RIGHT: LOGIN FORM -->
    <section class="form-panel">

        <div class="login-card">

            <div class="mobile-brand">
                <div class="brand-mark">CPC</div>
            </div>

            <div class="form-kicker">
                Administration Portal
            </div>

            <h2>Welcome back.</h2>

            <p class="form-description">
                Sign in to access the leadership database and
                manage research records.
            </p>

            @if($errors->any())
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}">
                @csrf

                <div class="form-group">
                    <label for="email">Email address</label>

                    <div class="input-wrap">
                        <i class="bi bi-envelope"></i>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter your email address"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="input-wrap">
                        <i class="bi bi-lock"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Show password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-option">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                        >
                        Remember me
                    </label>
                </div>

                <button type="submit" class="submit-button">
                    Sign in to dashboard
                    <i class="bi bi-arrow-right"></i>
                </button>

            </form>

            <div class="security-note">
                <i class="bi bi-shield-check"></i>
                Secure administrative authentication
            </div>

            <div class="form-bottom">
                CPC Leadership Directory<br>
                For authorised administrative use only.
            </div>

        </div>

    </section>

</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const password = document.getElementById('password');
        const icon = this.querySelector('i');

        const showing = password.type === 'text';

        password.type = showing ? 'password' : 'text';
        icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';

        this.setAttribute(
            'aria-label',
            showing ? 'Show password' : 'Hide password'
        );
    });
</script>

</body>
</html>
