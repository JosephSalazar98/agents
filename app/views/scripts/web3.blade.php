<script src="https://unpkg.com/@solana/web3.js@latest/lib/index.iife.min.js"></script>
<script>
    async function connectAndLogin() {
        if (!window.solana || !window.solana.isPhantom) {
            alert('Install Phantom');
            return;
        }

        // 1) Connect
        const {
            publicKey
        } = await window.solana.connect();

        // 2) Get challenge
        const ch = await fetch('/api/auth/web3/challenge', {
            credentials: 'include'
        }).then(r => r.json());
        const msgBytes = new TextEncoder().encode(ch.message);

        // 3) Sign exact bytes
        const {
            signature
        } = await window.solana.signMessage(msgBytes, 'utf8');

        // 4) Verify server-side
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

        // 5) Use session
        console.log('Logged in', data);
    }
</script>
