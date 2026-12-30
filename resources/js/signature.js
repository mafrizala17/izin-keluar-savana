/**
 * Inisialisasi kanvas tanda tangan digital (mendukung sentuhan & mouse).
 */
export function initSignaturePad(canvasId, inputId, clearButtonId) {
    const canvas = document.getElementById(canvasId);
    const input = document.getElementById(inputId);
    const clearButton = document.getElementById(clearButtonId);

    if (!canvas || !input) {
        return null;
    }

    const ctx = canvas.getContext('2d');
    let drawing = false;
    let hasDrawn = false;

    const resizeCanvas = () => {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const rect = canvas.getBoundingClientRect();
        if (rect.width === 0) {
            return;
        }
        canvas.width = rect.width * ratio;
        canvas.height = rect.height * ratio;
        ctx.scale(ratio, ratio);
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#0f172a';
    };

    resizeCanvas();

    const getPoint = (event) => {
        const rect = canvas.getBoundingClientRect();
        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        };
    };

    canvas.addEventListener('pointerdown', (event) => {
        drawing = true;
        hasDrawn = true;
        const point = getPoint(event);
        ctx.beginPath();
        ctx.moveTo(point.x, point.y);
        canvas.setPointerCapture(event.pointerId);
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) {
            return;
        }
        const point = getPoint(event);
        ctx.lineTo(point.x, point.y);
        ctx.stroke();
    });

    const stopDrawing = () => {
        if (!drawing) {
            return;
        }
        drawing = false;
        ctx.closePath();
        if (hasDrawn) {
            input.value = canvas.toDataURL('image/png');
        }
    };

    canvas.addEventListener('pointerup', stopDrawing);
    canvas.addEventListener('pointercancel', stopDrawing);

    clearButton?.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        input.value = '';
    });

    return {
        clear: () => clearButton?.click(),
        isEmpty: () => !hasDrawn || input.value === '',
    };
}

window.initSignaturePad = initSignaturePad;
