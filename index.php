<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validación de Minuta IMSS</title>
    <!-- CSS compactado en una línea con colores IMSS (#10312B, #BC955C, #691C32) -->
    <style>body{font-family:sans-serif;background:#f4f4f4;margin:0;padding:20px;display:flex;flex-direction:column;align-items:center}.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 4px 6px rgba(0,0,0,0.1);width:100%;max-width:400px;text-align:center;border-top:5px solid #10312B}h2,h3{color:#10312B;margin-top:0}canvas{border:2px dashed #BC955C;border-radius:4px;cursor:crosshair;touch-action:none;width:100%;max-width:100%;background:#fafafa}.btn{background:#10312B;color:#fff;border:none;padding:10px 20px;border-radius:4px;cursor:pointer;margin-top:10px;width:100%;font-size:16px;font-weight:bold}.btn-sec{background:#fff;color:#10312B;border:2px solid #10312B;padding:10px 20px;border-radius:4px;cursor:pointer;margin-top:10px;width:100%;font-size:16px;font-weight:bold}.hidden{display:none}#msj{margin-top:15px;font-weight:bold;color:#691C32}input[type="file"]{margin-top:15px;width:100%}</style>
</head>
<body>

    <div class="card">
        <h2>Firma de Minuta</h2>
        <div id="loading">Cargando datos de la minuta...</div>
        
        <div id="content" class="hidden">
            <h3 id="asunto_texto"></h3>
            <p>Por favor, dibuje su firma en el recuadro o adjunte una imagen.</p>
            
            <!-- * Contenedor del Canvas -->
            <div id="box_canvas">
                <canvas id="pizarra"></canvas>
                <button id="btn_limpiar" class="btn-sec">Limpiar Garabato</button>
            </div>

            <!-- * Contenedor para adjuntar archivo (alternativa) -->
            <div id="box_archivo" class="hidden">
                <input type="file" id="input_firma" accept="image/png, image/jpeg">
            </div>

            <button id="btn_cambiar_modo" class="btn-sec" style="border-color:#BC955C; color:#BC955C;">Prefiero adjuntar una imagen</button>
            <button id="btn_guardar" class="btn">Guardar Firma</button>
            
            <div id="msj"></div>
        </div>
    </div>

    <!-- ! Importamos Firebase Modular directo desde el CDN de Google -->
    <script type="module">
        import { initializeApp } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-app.js";
        import { getFirestore, doc, getDoc, updateDoc } from "https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore.js";

        // * 1. Tu configuración exacta
        const firebaseConfig = {
            apiKey: "AIzaSyDHzQZuCpOCylTOfESdGIwh53BU1v9E5Zg",
            authDomain: "firmas-minutas.firebaseapp.com",
            databaseURL: "https://firmas-minutas-default-rtdb.firebaseio.com",
            projectId: "firmas-minutas",
            storageBucket: "firmas-minutas.firebasestorage.app",
            messagingSenderId: "199964645534",
            appId: "1:199964645534:web:d1f3dcc9bd965765e9c38f"
        };

        // * Inicializar app y base de datos
        const app = initializeApp(firebaseConfig);
        const db = getFirestore(app);

        // * 2. Extraer el ID de la minuta desde la URL (ej: ?id=123)
        const urlParams = new URLSearchParams(window.location.search);
        const idMinuta = urlParams.get('id');

        const loading = document.getElementById('loading');
        const content = document.getElementById('content');
        const asuntoTexto = document.getElementById('asunto_texto');
        const msj = document.getElementById('msj');

        if (!idMinuta) {
            loading.innerText = "Error: Falta el ID de la minuta en la URL.";
        } else {
            // * 3. Consultar a Firebase si la minuta existe
            const minutaRef = doc(db, "firmas_pendientes", idMinuta);
            getDoc(minutaRef).then((docSnap) => {
                if (docSnap.exists()) {
                    loading.classList.add('hidden');
                    content.classList.remove('hidden');
                    asuntoTexto.innerText = docSnap.data().asunto;
                } else {
                    loading.innerText = "La minuta no existe o ya fue procesada.";
                }
            }).catch((error) => {
                loading.innerText = "Error al conectar con el servidor.";
                console.error(error);
            });
        }

        // * ================= LOGICA DEL CANVAS Y BOTONES ================= * //
        const canvas = document.getElementById('pizarra');
        const ctx = canvas.getContext('2d');
        let isDrawing = false;
        let modoUpload = false; // true = Subir archivo, false = Dibujar

        // Ajustar resolución del canvas para que no se vea pixeleado
        canvas.width = canvas.offsetWidth;
        canvas.height = 200;

        // * Eventos Mouse
        canvas.addEventListener('mousedown', (e) => { isDrawing = true; ctx.beginPath(); ctx.moveTo(e.offsetX, e.offsetY); });
        canvas.addEventListener('mousemove', (e) => { if(isDrawing){ ctx.lineTo(e.offsetX, e.offsetY); ctx.stroke(); } });
        canvas.addEventListener('mouseup', () => isDrawing = false);
        
        // * Eventos Touch (Celulares)
        canvas.addEventListener('touchstart', (e) => { 
            e.preventDefault(); isDrawing = true; 
            const rect = canvas.getBoundingClientRect();
            ctx.beginPath(); ctx.moveTo(e.touches[0].clientX - rect.left, e.touches[0].clientY - rect.top); 
        });
        canvas.addEventListener('touchmove', (e) => { 
            e.preventDefault(); 
            if(isDrawing){ 
                const rect = canvas.getBoundingClientRect();
                ctx.lineTo(e.touches[0].clientX - rect.left, e.touches[0].clientY - rect.top); ctx.stroke(); 
            } 
        });
        canvas.addEventListener('touchend', () => isDrawing = false);

        // * Limpiar Pizarra
        document.getElementById('btn_limpiar').addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        });

        // * Cambiar entre dibujar o subir foto
        const btnCambiar = document.getElementById('btn_cambiar_modo');
        btnCambiar.addEventListener('click', () => {
            modoUpload = !modoUpload;
            document.getElementById('box_canvas').classList.toggle('hidden');
            document.getElementById('box_archivo').classList.toggle('hidden');
            btnCambiar.innerText = modoUpload ? "Prefiero dibujar mi firma" : "Prefiero adjuntar una imagen";
        });

        // * Guardar firma en Firebase
        document.getElementById('btn_guardar').addEventListener('click', async () => {
            msj.innerText = "Guardando firma, aguanta un momento...";
            let firmaBase64 = "";

            if (modoUpload) {
                // ? Leer archivo subido
                const fileInput = document.getElementById('input_firma');
                if (fileInput.files.length === 0) {
                    msj.innerText = "No mames, sube una imagen primero.";
                    return;
                }
                const file = fileInput.files[0];
                const reader = new FileReader();
                reader.onloadend = async () => {
                    await enviarFirma(reader.result);
                };
                reader.readAsDataURL(file);
            } else {
                // ? Leer canvas
                firmaBase64 = canvas.toDataURL('image/png');
                await enviarFirma(firmaBase64);
            }
        });

        async function enviarFirma(base64Data) {
            try {
                const minutaRef = doc(db, "firmas_pendientes", idMinuta);
                await updateDoc(minutaRef, {
                    firma_base64: base64Data,
                    estatus: "Firmado"
                });
                msj.style.color = "#235B4E"; // Verde IMSS
                msj.innerText = "¡Firma capturada con éxito! Ya puedes cerrar esta ventana.";
                document.getElementById('btn_guardar').disabled = true;
            } catch (error) {
                msj.innerText = "Error al guardar la firma.";
                console.error(error);
            }
        }
    </script>
</body>
</html>