<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// --- PROCESAR EL GUARDADO DE LA CUENTA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_cuenta'])) {
    $precio = filter_var($_POST['total'], FILTER_VALIDATE_FLOAT);
    $operacion = trim($_POST['operacion'] ?? '');
    $usuario_id = $_SESSION['user_id'];

    if ($precio !== false && $precio >= 0) {
        $stmt = $pdo->prepare("INSERT INTO cuentas (usuario_id, operacion, precio) VALUES (?, ?, ?)");
        if ($stmt->execute([$usuario_id, $operacion, $precio])) {
            $mensaje = "¡Cuenta guardada! Operación: $operacion = $" . number_format($precio, 2);
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Hubo un error al guardar la cuenta.";
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "El resultado de la calculadora no es un número válido.";
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calculadora - AgroSistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        body {
            background-color: #000000;
            color: #ffffff;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Roboto", sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .calculator-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px 0 50px 0;
        }

        .calculator {
            width: 360px;
            background-color: #000000;
            border-radius: 50px;
            padding: 20px 20px 30px 20px;
            box-shadow: 0 25px 60px rgba(255, 255, 255, 0.12), inset 0 0 0 2px #222;
            border: 1px solid #333;
            position: relative;
        }

        /* Botón de historial arriba a la izquierda */
        .btn-historial {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background-color: #2c2c2e;
            color: #ff9f0a;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.4rem;
            text-decoration: none;
            transition: background-color 0.2s, transform 0.1s;
            z-index: 10;
        }

        .btn-historial:hover {
            background-color: #3a3a3c;
            color: #ffb340;
        }

        .btn-historial:active {
            transform: scale(0.92);
        }

        .display-container {
            text-align: right;
            padding: 10px 10px 20px 10px;
            min-height: 160px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            overflow: hidden;
        }

        #expression {
            font-size: 2.8rem;
            font-weight: 300;
            color: #ffffff;
            line-height: 1.2;
            white-space: nowrap;
            overflow-x: auto;
            letter-spacing: -0.5px;
            transition: all 0.2s ease;
            scrollbar-width: none;
        }
        #expression::-webkit-scrollbar { display: none; }

        #expression.small {
            font-size: 1.5rem;
            color: #8e8e93;
            font-weight: 400;
        }

        #result {
            font-size: 3.8rem;
            font-weight: 300;
            color: #ffffff;
            line-height: 1.1;
            margin-top: 5px;
            white-space: nowrap;
            overflow: hidden;
            display: none;
        }

        .buttons {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .btn-calc {
            aspect-ratio: 1 / 1;
            border-radius: 50%;
            border: none;
            font-size: 2rem;
            font-weight: 400;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: filter 0.12s, transform 0.08s;
            user-select: none;
            padding: 0;
            width: 100%;
        }

        .btn-calc:active {
            filter: brightness(1.5);
            transform: scale(0.95);
        }

        .btn-top-gray {
            background-color: #5c5c5e;
            color: #ffffff;
            font-size: 1.7rem;
        }

        .btn-dark {
            background-color: #333333;
            color: #ffffff;
        }

        .btn-orange {
            background-color: #ff9f0a;
            color: #ffffff;
            font-size: 2.4rem;
        }

        .icon-backspace {
            width: 28px;
            height: 28px;
            stroke: #ffffff;
            stroke-width: 2;
            fill: none;
        }

        #btnGuardarContainer {
            margin-top: 25px;
            display: none; 
            width: 360px;
        }

        #btnGuardar {
            width: 100%;
            padding: 15px;
            font-size: 1.2rem;
            font-weight: bold;
            border-radius: 20px;
            background-color: #198754;
            border: none;
            color: white;
            box-shadow: 0 4px 10px rgba(25, 135, 84, 0.4);
            transition: background-color 0.2s;
        }

        #btnGuardar:hover {
            background-color: #157347;
        }

        .alert {
            border-radius: 12px;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container calculator-container">
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show text-center w-100 mb-3" style="max-width: 360px;" role="alert">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <div class="calculator">
        <!-- Botón de historial arriba a la izquierda -->
        <a href="historial_cuentas.php" class="btn-historial" title="Ver historial de operaciones">
            <i class="bi bi-clock-history"></i>
        </a>

        <div class="display-container">
            <div id="expression">0</div>
            <div id="result"></div>
        </div>
        
        <div class="buttons">
            <button class="btn-calc btn-top-gray" onclick="clearAll()">C</button>
            <button class="btn-calc btn-top-gray" onclick="percent()">%</button>
            <button class="btn-calc btn-orange" onclick="appendOperator('÷')">÷</button>
            <button class="btn-calc btn-top-gray" onclick="backspace()">
                <svg class="icon-backspace" viewBox="0 0 24 24">
                    <path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"></path>
                    <line x1="18" y1="9" x2="12" y2="15"></line>
                    <line x1="12" y1="9" x2="18" y2="15"></line>
                </svg>
            </button>

            <button class="btn-calc btn-dark" onclick="appendNumber('7')">7</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('8')">8</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('9')">9</button>
            <button class="btn-calc btn-orange" onclick="appendOperator('×')">×</button>

            <button class="btn-calc btn-dark" onclick="appendNumber('4')">4</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('5')">5</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('6')">6</button>
            <button class="btn-calc btn-orange" onclick="appendOperator('−')">−</button>

            <button class="btn-calc btn-dark" onclick="appendNumber('1')">1</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('2')">2</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('3')">3</button>
            <button class="btn-calc btn-orange" onclick="appendOperator('+')">+</button>

            <button class="btn-calc btn-dark" onclick="toggleSign()">+/−</button>
            <button class="btn-calc btn-dark" onclick="appendNumber('0')">0</button>
            <button class="btn-calc btn-dark" onclick="appendDecimal()">.</button>
            <button class="btn-calc btn-orange" onclick="calculate()">=</button>
        </div>
    </div>

    <div id="btnGuardarContainer">
        <form method="POST" id="formGuardar">
            <input type="hidden" name="guardar_cuenta" value="1">
            <input type="hidden" name="operacion" id="inputOperacion" value="">
            <input type="hidden" name="total" id="inputTotal" value="">
            <button type="submit" id="btnGuardar">Guardar y Nuevo Cliente</button>
        </form>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    let expression = '0';
    let hasResult = false;
    let lastResult = null;

    const exprEl = document.getElementById('expression');
    const resultEl = document.getElementById('result');
    const btnGuardarContainer = document.getElementById('btnGuardarContainer');
    const inputTotal = document.getElementById('inputTotal');
    const inputOperacion = document.getElementById('inputOperacion');

    function updateScreen() {
        if (hasResult) {
            exprEl.classList.add('small');
            resultEl.style.display = 'block';
        } else {
            exprEl.classList.remove('small');
            resultEl.style.display = 'none';
            exprEl.textContent = expression;
        }
        exprEl.scrollLeft = exprEl.scrollWidth;
    }

    function appendNumber(num) {
        if (hasResult) {
            expression = num;
            hasResult = false;
            lastResult = null;
            hideGuardar();
        } else {
            if (expression === '0') {
                expression = num;
            } else {
                expression += num;
            }
        }
        updateScreen();
    }

    function appendDecimal() {
        if (hasResult) {
            expression = '0.';
            hasResult = false;
            lastResult = null;
            hideGuardar();
        } else {
            const parts = expression.split(/[+−×÷]/);
            const lastNumber = parts[parts.length - 1];
            if (!lastNumber.includes('.')) {
                expression += '.';
            }
        }
        updateScreen();
    }

    function appendOperator(op) {
        if (hasResult) {
            expression = lastResult.toString();
            hasResult = false;
            resultEl.style.display = 'none';
            exprEl.classList.remove('small');
        }
        
        if ('+−×÷'.includes(expression.slice(-1))) {
            expression = expression.slice(0, -1) + op;
        } else {
            expression += op;
        }
        updateScreen();
    }

    function clearAll() {
        expression = '0';
        hasResult = false;
        lastResult = null;
        resultEl.style.display = 'none';
        exprEl.classList.remove('small');
        hideGuardar();
        updateScreen();
    }

    function backspace() {
        if (hasResult) {
            hasResult = false;
            resultEl.style.display = 'none';
            exprEl.classList.remove('small');
            hideGuardar();
            updateScreen();
            return;
        }
        if (expression.length > 1) {
            expression = expression.slice(0, -1);
        } else {
            expression = '0';
        }
        updateScreen();
    }

    function percent() {
        const parts = expression.split(/([+−×÷])/);
        const lastIdx = parts.length - 1;
        const lastNum = parseFloat(parts[lastIdx]);
        if (!isNaN(lastNum)) {
            parts[lastIdx] = (lastNum / 100).toString();
            expression = parts.join('');
        }
        updateScreen();
    }

    function toggleSign() {
        const parts = expression.split(/([+−×÷])/);
        const lastIdx = parts.length - 1;
        const lastNum = parseFloat(parts[lastIdx]);
        if (!isNaN(lastNum) && lastNum !== 0) {
            parts[lastIdx] = (lastNum * -1).toString();
            expression = parts.join('');
        }
        updateScreen();
    }

    function calculate() {
        let evalStr = expression
            .replace(/×/g, '*')
            .replace(/÷/g, '/')
            .replace(/−/g, '-');

        if ('+−×÷'.includes(evalStr.slice(-1))) {
            evalStr = evalStr.slice(0, -1);
        }

        try {
            const res = Function('"use strict"; return (' + evalStr + ')')();
            
            if (!isFinite(res)) {
                resultEl.textContent = 'Error';
                resultEl.style.display = 'block';
                return;
            }

            const cleanRes = Math.round(res * 100000000) / 100000000;
            lastResult = cleanRes;

            exprEl.textContent = expression;
            exprEl.classList.add('small');
            resultEl.textContent = '= ' + cleanRes;
            resultEl.style.display = 'block';
            hasResult = true;

            // Guardamos también la operación en el input oculto
            inputTotal.value = cleanRes;
            inputOperacion.value = expression;
            btnGuardarContainer.style.display = 'block';

            exprEl.scrollLeft = exprEl.scrollWidth;
        } catch (e) {
            resultEl.textContent = 'Error';
            resultEl.style.display = 'block';
        }
    }

    function hideGuardar() {
        btnGuardarContainer.style.display = 'none';
        resultEl.style.display = 'none';
        exprEl.classList.remove('small');
        lastResult = null;
    }

    document.addEventListener('keydown', function(e) {
        if (e.key >= '0' && e.key <= '9') appendNumber(e.key);
        if (e.key === '.') appendDecimal();
        if (e.key === '+') appendOperator('+');
        if (e.key === '-') appendOperator('−');
        if (e.key === '*') appendOperator('×');
        if (e.key === '/') { e.preventDefault(); appendOperator('÷'); }
        if (e.key === 'Enter' || e.key === '=') { e.preventDefault(); calculate(); }
        if (e.key === 'Escape') clearAll();
        if (e.key === 'Backspace') { e.preventDefault(); backspace(); }
    });

    updateScreen();
</script>

</body>
</html>