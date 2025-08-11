<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ _env('APP_NAME', 'My Leaf MVC App') }}</title>
    <link rel="shortcut icon" href="https://leafphp.dev/logo-circle.png" type="image/x-icon">

    @vite('css/styles.css')

    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap"
        rel="stylesheet">

    @alpine
</head>

<body>
    <section class="hero" id="top">
        <div class="hero__bg" aria-hidden="true"></div>

        <header class="hero__brand">
            <span class="brand">Semantica</span>
        </header>

        <div class="hero__container">
            <h1 class="hero__title">
                Build agents that <span class="hero__ink">map ideas</span> and
                <span class="hero__ink hero__ink--alt">surface hidden links</span>.
            </h1>

            <p class="hero__subtitle">
                Autonomous semantic trees. Cosine-bridged nodes. Actionable outputs.
            </p>

            @php
                $wallet = session()->get('wallet');
                $short = $wallet ? substr($wallet, 0, 4) . '…' . substr($wallet, -4) : null;
            @endphp

            <div class="hero__actions">
                @if ($wallet)
                    <span class="meta-chip">{{ $short }}</span>
                    <form action="/api/auth/logout" method="POST" style="display:inline;">
                        <button class="btn btn--secondary" type="submit">Disconnect</button>
                    </form>
                @else
                    <button class="btn btn--primary" type="button" onclick="connectAndLogin()">Connect Wallet</button>
                @endif
            </div>

            @if ($wallet)
                <div class="hero__meta">
                    <span class="meta-chip">Credits: {{ $credits ?? 0 }}</span>
                </div>
            @endif

            <ul class="feature-list" id="how-it-works">
                <li class="feature-list__item">
                    <span class="feature-list__label">Tree expansion</span>
                    <span class="feature-list__desc">Grow graphs in real time from any input.</span>
                </li>
                <li class="feature-list__item">
                    <span class="feature-list__label">Bridges</span>
                    <span class="feature-list__desc">Surface hidden connections with embeddings.</span>
                </li>
                <li class="feature-list__item">
                    <span class="feature-list__label">Actions</span>
                    <span class="feature-list__desc">Trigger replies, posts, or webhooks.</span>
                </li>
            </ul>
        </div>
    </section>

    <script src="https://unpkg.com/@solana/web3.js@latest/lib/index.iife.min.js"></script>
    <script>
        async function connectAndLogin() {
            if (!window.solana?.isPhantom) {
                alert('Install Phantom');
                return;
            }

            try {
                const {
                    publicKey
                } = await window.solana.connect();

                const chRes = await fetch('/api/auth/web3/challenge', {
                    credentials: 'include'
                });
                const ch = await chRes.json();
                if (!ch.message || !ch.nonce) throw new Error('Bad challenge');

                const msgBytes = new TextEncoder().encode(ch.message);
                const {
                    signature
                } = await window.solana.signMessage(msgBytes, 'utf8');

                const res = await fetch('/api/auth/web3/verify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    credentials: 'include',
                    body: JSON.stringify({
                        address: publicKey.toString(),
                        nonce: ch.nonce,
                        signature: Array.from(signature)
                    })
                });

                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Auth failed');

                // ✅ Redirect to dashboard after successful login
                window.location.href = '/dashboard';
            } catch (err) {
                console.error(err);
                alert(err.message || 'Connection error');
            }
        }
    </script>
    @if ($flash = request()->flash('message'))
        <div class="flash-msg flash-msg--{{ $flash['type'] }}">
            <span class="flash-msg__text">{{ $flash['text'] }}</span>
            <button class="flash-msg__close" onclick="this.parentElement.remove()">×</button>
        </div>
    @endif



</body>

</html>
