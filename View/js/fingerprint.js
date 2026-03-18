function getCanvasFingerprint() {
    try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        ctx.textBaseline = 'top';
        ctx.font = '14px Arial';
        ctx.fillStyle = '#f60';
        ctx.fillRect(125, 1, 62, 20);
        ctx.fillStyle = '#069';
        ctx.fillText('fingerprint', 2, 15);
        ctx.fillStyle = 'rgba(102, 204, 0, 0.7)';
        ctx.fillText('fingerprint', 4, 17);
        return canvas.toDataURL();
    } catch (e) {
        return 'canvas_unsupported';
    }
}

function getWebGLFingerprint() {
    try {
        const canvas = document.createElement('canvas');
        const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
        if (!gl) return 'webgl_unsupported';
        const debugInfo = gl.getExtension('WEBGL_debug_renderer_info');
        return debugInfo
            ? gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL)
            : 'webgl_no_debug';
    } catch (e) {
        return 'webgl_error';
    }
}

function getAudioFingerprint(callback) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = ctx.createOscillator();
        const analyser   = ctx.createAnalyser();
        const gain       = ctx.createGain();
        const scriptProcessor = ctx.createScriptProcessor(4096, 1, 1);

        oscillator.type = 'triangle';
        oscillator.frequency.setValueAtTime(10000, ctx.currentTime);
        gain.gain.setValueAtTime(0, ctx.currentTime);

        oscillator.connect(analyser);
        analyser.connect(scriptProcessor);
        scriptProcessor.connect(gain);
        gain.connect(ctx.destination);

        oscillator.start(0);

        scriptProcessor.onaudioprocess = function (e) {
            const data = e.inputBuffer.getChannelData(0);
            let sum = 0;
            for (let i = 0; i < data.length; i++) {
                sum += Math.abs(data[i]);
            }
            oscillator.stop();
            scriptProcessor.disconnect();
            ctx.close();
            callback(sum.toString());
        };
    } catch (e) {
        callback('audio_unsupported');
    }
}

function buildFingerprint(callback) {
    getAudioFingerprint(function (audioFp) {
        const raw = {
            userAgent:    navigator.userAgent,
            language:     navigator.language,
            languages:    (navigator.languages || []).join(','),
            timezone:     Intl.DateTimeFormat().resolvedOptions().timeZone,
            timezoneOffset: new Date().getTimezoneOffset(),
            screen:       `${screen.width}x${screen.height}x${screen.colorDepth}`,
            pixelRatio:   window.devicePixelRatio || 1,
            platform:     navigator.platform,
            cores:        navigator.hardwareConcurrency || 'unknown',
            memory:       navigator.deviceMemory || 'unknown',
            cookiesEnabled: navigator.cookieEnabled,
            doNotTrack:   navigator.doNotTrack || 'unknown',
            plugins:      Array.from(navigator.plugins || []).map(p => p.name).join('|'),
            canvas:       getCanvasFingerprint(),
            webgl:        getWebGLFingerprint(),
            audio:        audioFp,
            touchPoints:  navigator.maxTouchPoints || 0,
        };

        // Hash simple pour réduire la taille
        const str = JSON.stringify(raw);
        let hash = 0;
        for (let i = 0; i < str.length; i++) {
            const char = str.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash;
        }
        callback(Math.abs(hash).toString(16));
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.login-form');
    if (!form) return;

    buildFingerprint(function (fp) {
        let input = document.getElementById('fingerprint');
        if (!input) {
            input = document.createElement('input');
            input.type  = 'hidden';
            input.id    = 'fingerprint';
            input.name  = 'fingerprint';
            form.appendChild(input);
        }
        input.value = fp;
    });
});