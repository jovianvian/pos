/**
 * Face Verification Helper using face-api.js
 * Antigravity Coding Assistant
 */
window.FaceVerification = (function() {
    let modelsLoaded = false;
    const MODEL_URL = '/models/';

    async function loadModels(onStatusUpdate) {
        if (modelsLoaded) return true;
        
        try {
            if (onStatusUpdate) onStatusUpdate('Menyiapkan mesin AI...');
            
            // Set backend to webgl, fallback to cpu to avoid wasm initialization errors
            try {
                await faceapi.tf.setBackend('webgl');
            } catch (e) {
                console.warn('WebGL backend failed, falling back to CPU:', e);
                try {
                    await faceapi.tf.setBackend('cpu');
                } catch (err) {
                    console.error('CPU backend failed:', err);
                }
            }
            
            // Wait for TFJS to be ready
            await faceapi.tf.ready();

            if (onStatusUpdate) onStatusUpdate('Memuat model deteksi wajah (1/3)...');
            await faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL);
            
            if (onStatusUpdate) onStatusUpdate('Memuat model kontur wajah (2/3)...');
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
            
            if (onStatusUpdate) onStatusUpdate('Memuat model pencocokan wajah (3/3)...');
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
            
            modelsLoaded = true;
            if (onStatusUpdate) onStatusUpdate('Model verifikasi berhasil dimuat.');
            return true;
        } catch (error) {
            console.error('Error loading face-api models:', error);
            if (onStatusUpdate) onStatusUpdate('Gagal memuat model: ' + error.message, true);
            return false;
        }
    }

    async function loadImage(base64Str) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = (err) => reject(err);
            img.src = base64Str;
        });
    }

    async function detectFaceDescriptor(base64Str) {
        try {
            const img = await loadImage(base64Str);
            const detection = await faceapi.detectSingleFace(img)
                .withFaceLandmarks()
                .withFaceDescriptor();
            
            return detection ? detection.descriptor : null;
        } catch (error) {
            console.error('Error detecting face:', error);
            return null;
        }
    }

    async function verifyFacePresence(base64Str) {
        const desc = await detectFaceDescriptor(base64Str);
        return desc !== null;
    }

    async function compareFaces(base64Str1, base64Str2) {
        const desc1 = await detectFaceDescriptor(base64Str1);
        if (!desc1) {
            return { success: false, error: 'Wajah tidak terdeteksi pada foto awal shift.' };
        }

        const desc2 = await detectFaceDescriptor(base64Str2);
        if (!desc2) {
            return { success: false, error: 'Wajah tidak terdeteksi pada foto verifikasi tutup shift.' };
        }

        const distance = faceapi.euclideanDistance(desc1, desc2);
        // Map distance to a user-friendly similarity percentage using a piecewise drop-off curve.
        // A Euclidean distance of 0.40 maps exactly to 90% similarity.
        // As distance exceeds 0.40, similarity drops rapidly to prevent false matches of similar-looking people.
        let rawSimilarity = 0;
        if (distance <= 0.3) {
            // distance 0.0 -> 100%, 0.3 -> 95%
            rawSimilarity = 100 - (distance / 0.3) * 5;
        } else if (distance <= 0.4) {
            // distance 0.3 -> 95%, 0.4 -> 90% (threshold boundary)
            rawSimilarity = 95 - ((distance - 0.3) / 0.1) * 5;
        } else if (distance <= 0.5) {
            // distance 0.4 -> 90%, 0.5 -> 75%
            rawSimilarity = 90 - ((distance - 0.4) / 0.1) * 15;
        } else if (distance <= 0.6) {
            // distance 0.5 -> 75%, 0.6 -> 60% (standard tfjs match boundary)
            rawSimilarity = 75 - ((distance - 0.5) / 0.1) * 15;
        } else if (distance <= 0.8) {
            // distance 0.6 -> 60%, 0.8 -> 30%
            rawSimilarity = 60 - ((distance - 0.6) / 0.2) * 30;
        } else {
            // distance 0.8 -> 30%, >= 1.0 -> 0%
            rawSimilarity = Math.max(0, 30 - ((distance - 0.8) / 0.2) * 30);
        }
        const similarity = Math.round(rawSimilarity);

        return {
            success: true,
            distance: distance,
            similarity: similarity,
            isMatch: similarity >= 90
        };
    }

    return {
        loadModels,
        verifyFacePresence,
        compareFaces,
        isLoaded: () => modelsLoaded
    };
})();
