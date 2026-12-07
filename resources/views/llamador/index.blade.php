
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Llamador - Pollería Bico</title>
    <x-favicons />

    @vite(['resources/js/app.js'])

    <style>
        body {
            margin: 0;
            background: #2b172c;
            color: white;
            font-family: Arial, sans-serif;
            text-align: center;
        }

        header {
            padding: 20px 25px 10px;
            color: #ffb33f;
            font-size: 28px;
            font-weight: bold;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .logo-llamador {
            height: 76px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            border-radius: 12px;
            border: 1px solid rgba(255, 179, 63, 0.25);
        }

        .numero {
            font-size: 110px;
            color: #ffbd4a;
            font-weight: bold;
            margin: 20px;
        }

        .estado {
            font-size: 30px;
            color: #65e69b;
        }

        .pedidos {
            max-width: 600px;
            margin: 30px auto;
            padding: 15px;
        }

        .pedido {
            background: #3a203b;
            border: 1px solid rgba(255, 179, 63, 0.2);
            padding: 15px;
            margin: 10px;
            border-radius: 10px;
            font-size: 22px;
        }

        #pantallaInicio {
            position: fixed;
            inset: 0;
            background: #2b172c;
            z-index: 10;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            padding: 20px;
        }

        #pantallaInicio h1 {
            color: #ffb33f;
            font-size: 32px;
        }

        #pantallaInicio p {
            font-size: 18px;
            margin-bottom: 25px;
        }

        #btnIniciar {
            padding: 18px 35px;
            background: #e88a21;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }

        #btnIniciar:hover {
            background: #ffb33f;
        }
    </style>
</head>

<body>

    <!-- Pantalla de activación inicial -->
    <div id="pantallaInicio">
        <img src="{{ asset('images/branding/logo-bico.png') }}" alt="Pollería Bico" class="logo-llamador" style="height: 105px; margin-bottom: 14px;">
        <h1>POLLERÍA BICO</h1>
        <p>El sistema de llamados está preparado.</p>

        <button id="btnIniciar" onclick="iniciarLlamador()">
            🔊 INICIAR LLAMADOR
        </button>
    </div>

    <header>
        <img src="{{ asset('images/branding/logo-bico.png') }}" alt="Pollería Bico" class="logo-llamador">
        <span>POLLERÍA BICO</span>
    </header>

    <h2>LLAMADO DE PEDIDOS</h2>

    <div class="numero" id="numero">---</div>

    <div class="estado" id="mensaje">
        ESPERANDO PEDIDOS...
    </div>

    <div class="pedidos">
        <h2>Pedidos listos</h2>
        <div id="lista"></div>
    </div>

    <script>

        let audioContext = null;
        let iniciado = false;

        // Activar llamador una sola vez
        async function iniciarLlamador() {

            if (iniciado) return;

            try {

                audioContext = new (
                    window.AudioContext || window.webkitAudioContext
                )();

                await audioContext.resume();

                // Probar que el audio funciona
                campanita();

                hablar('Sistema de llamados de Pollería Bico activado');

                iniciado = true;

                document.getElementById('pantallaInicio').style.display =
                    'none';

            } catch (error) {

                console.error('No se pudo activar el sonido:', error);

                alert('No se pudo activar el sonido. Intenta nuevamente.');

            }
        }

        // Campanita
        function campanita() {

            if (!audioContext) return;

            const oscilador = audioContext.createOscillator();
            const volumen = audioContext.createGain();

            oscilador.connect(volumen);
            volumen.connect(audioContext.destination);

            oscilador.frequency.value = 880;
            volumen.gain.value = 0.18;

            oscilador.start();

            volumen.gain.exponentialRampToValueAtTime(
                0.001,
                audioContext.currentTime + 0.8
            );

            oscilador.stop(audioContext.currentTime + 0.8);
        }

        // Voz automática
        function hablar(texto) {

            if (!('speechSynthesis' in window)) return;

            speechSynthesis.cancel();

            const voz = new SpeechSynthesisUtterance(texto);

            voz.lang = 'es-PE';
            voz.rate = 0.9;
            voz.pitch = 1;

            speechSynthesis.speak(voz);
        }

        // Mostrar pedidos que ya estaban listos
        async function consultarPedidos() {

            try {

                const respuesta = await fetch('/llamador/listos');

                if (!respuesta.ok) {
                    throw new Error('Error al consultar pedidos');
                }

                const pedidos = await respuesta.json();

                const lista = document.getElementById('lista');

                lista.innerHTML = '';

                pedidos.forEach(pedido => {

                    const numero = String(pedido.numero_turno)
                        .padStart(3, '0');

                    const elemento = document.createElement('div');

                    elemento.className = 'pedido';

                    elemento.textContent =
                        'Turno ' + numero + ' - ¡LISTO!';

                    lista.appendChild(elemento);

                });

            } catch (error) {

                console.error('Error consultando pedidos:', error);

            }
        }

        // Recibir pedidos nuevos mediante WebSocket
        function escucharPedidos() {

            if (!window.Echo) {
                console.error('Laravel Echo no está disponible');
                return;
            }

            window.Echo.channel('pedidos')
                .listen('.pedido.listo', (evento) => {

                    const numero = String(evento.numero_turno)
                        .padStart(3, '0');

                    document.getElementById('numero').textContent =
                        numero;

                    document.getElementById('mensaje').textContent =
                        '¡SU PEDIDO ESTÁ LISTO!';

                    consultarPedidos();

                    // Solo anunciar cuando el llamador esté activado
                    if (!iniciado) return;

                    campanita();

                    setTimeout(() => {

                        hablar(
                            'Atención. Turno ' +
                            evento.numero_turno +
                            '. Su pedido está listo. Por favor, acérquese.'
                        );

                    }, 1000);

                });
        }

        // Cargar pantalla y conectar WebSocket
        document.addEventListener('DOMContentLoaded', () => {

            consultarPedidos();

            escucharPedidos();

        });

    </script>

</body>
</html>
