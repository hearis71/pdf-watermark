<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PDF → Watermark → Enkripsi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

  <style>
    body {
      font-family: system-ui, sans-serif;
      padding: 16px;
    }

    button {
      padding: 10px 14px;
      font-size: 16px;
    }

    canvas {
      width: 100%;
      margin-top: 12px;
      border: 1px solid #ccc;
    }

    input {
      padding: 8px;
      font-size: 14px;
    }
  </style>

</head>

<body class="bg-light">

  <div class="container py-4">
    <div class="card shadow-sm">
      <div class="card-body">

        <h5 class="card-title mb-3 text-center">
          PDF → Watermark → Enkripsi
        </h5>

        <div class="mb-3">
          <label class="form-label">Upload PDF</label>
          <input type="file" id="pdfInput" class="form-control" accept="application/pdf">
          <small id="pdfInfo" class="text-muted d-block mt-1">Belum ada file PDF dipilih.</small>
        </div>

        <div class="mb-3">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="usePassword" checked>
            <label class="form-check-label" for="usePassword">
              Gunakan Password PDF
            </label>
          </div>

          <input type="password" id="pdfPass" class="form-control" value="95jamikmi">
        </div>


        <div class="d-grid">
          <button id="downloadPDF" class="btn btn-primary" disabled>
            Download + Enkripsi
          </button>
        </div>

        <div id="progressWrapper" class="mt-3 d-none">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <small id="progressText" class="text-muted">Menunggu proses...</small>
            <small id="progressPercent" class="text-muted">0%</small>
          </div>
          <div class="progress" role="progressbar" aria-label="Progress Watermark" aria-valuemin="0" aria-valuemax="100">
            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
          </div>
        </div>

        <canvas id="canvas" class="w-100 border rounded mt-3"></canvas>

      </div>
    </div>
  </div>

</body>


<script>
  let originalFileName = "hasil";
  let withoutPassword = false;

  pdfjsLib.GlobalWorkerOptions.workerSrc =
    "https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js";

  const canvas = document.getElementById("canvas");
  const ctx = canvas.getContext("2d");
  const downloadBtn = document.getElementById("downloadPDF");
  const progressWrapper = document.getElementById("progressWrapper");
  const progressBar = document.getElementById("progressBar");
  const progressText = document.getElementById("progressText");
  const progressPercent = document.getElementById("progressPercent");
  const pdfInfo = document.getElementById("pdfInfo");

  const watermark = new Image();
  watermark.src = "watermark.png";

  const WATERMARK_STYLE = {
    widthRatio: 0.40,
    gapXRatio: 0.00,
    gapYRatio: 0.03,
    opacity: 0.33,
    angleDeg: -37,
    offsetXRatio: 0.90,
    offsetYRatio: 0.80,
    staggerRows: true
  };

  const PDF_OUTPUT_STYLE = {
    renderScale: 1.20,
    imageType: "JPEG",
    imageQuality: 0.90,
    imageCompression: "MEDIUM"
  };

  function ensureWatermarkReady() {
    if (watermark.complete && watermark.naturalWidth > 0) {
      return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
      watermark.onload = () => resolve();
      watermark.onerror = () => reject(new Error("Gagal memuat watermark.png"));
    });
  }

  function setProgress(percent, text) {
    const safePercent = Math.max(0, Math.min(100, Math.round(percent)));
    progressBar.style.width = `${safePercent}%`;
    progressBar.setAttribute("aria-valuenow", String(safePercent));
    progressPercent.textContent = `${safePercent}%`;

    if (text) {
      progressText.textContent = text;
    }

    if (safePercent >= 100) {
      progressBar.classList.remove("progress-bar-animated", "progress-bar-striped");
      progressBar.classList.add("bg-success");
    }
  }

  function resetProgress() {
    progressBar.classList.add("progress-bar-animated", "progress-bar-striped");
    progressBar.classList.remove("bg-success");
    setProgress(0, "Menunggu proses...");
  }

  let pdfDoc = null;


  const usePasswordToggle = document.getElementById("usePassword");
  const pdfPassInput = document.getElementById("pdfPass");

  usePasswordToggle.addEventListener("change", () => {
    if (usePasswordToggle.checked) {
      pdfPassInput.disabled = false;
      pdfPassInput.value = "95jamikmi";
    } else {
      pdfPassInput.value = "";
      pdfPassInput.disabled = true;
    }
  });




  document.getElementById("pdfInput").addEventListener("change", async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    originalFileName = file.name.replace(/\.pdf$/i, "");

    const buffer = await file.arrayBuffer();
    pdfDoc = await pdfjsLib.getDocument({ data: buffer }).promise;

    pdfInfo.textContent = `PDF dimuat: ${pdfDoc.numPages} halaman`;
    pdfInfo.classList.remove("text-muted");
    pdfInfo.classList.add("text-success");
    downloadBtn.disabled = false;
  });


  downloadBtn.addEventListener("click", async () => {
    if (!pdfDoc) return;

    progressWrapper.classList.remove("d-none");
    resetProgress();
    downloadBtn.disabled = true;

    try {
      setProgress(3, "Memuat watermark...");
      await ensureWatermarkReady();

      let password = pdfPassInput.value;

      if (usePasswordToggle.checked && !password) {
        alert("Password wajib diisi atau matikan opsi password");
        return;
      }

      if (!usePasswordToggle.checked) {
        password = "";
      }

      const { jsPDF } = window.jspdf;
      let pdf = null;

      for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
        setProgress(5 + ((pageNum - 1) / pdfDoc.numPages) * 80, `Memproses halaman ${pageNum}/${pdfDoc.numPages}...`);

        const page = await pdfDoc.getPage(pageNum);
        const viewport = page.getViewport({ scale: PDF_OUTPUT_STYLE.renderScale });

        canvas.width = viewport.width;
        canvas.height = viewport.height;

        await page.render({ canvasContext: ctx, viewport }).promise;

        const wmWidth = canvas.width * WATERMARK_STYLE.widthRatio;
        const wmHeight = wmWidth * (watermark.height / watermark.width);
        const angleRad = (WATERMARK_STYLE.angleDeg * Math.PI) / 180;
        const absCos = Math.abs(Math.cos(angleRad));
        const absSin = Math.abs(Math.sin(angleRad));
        const rotatedTileWidth = (wmWidth * absCos) + (wmHeight * absSin);
        const rotatedTileHeight = (wmWidth * absSin) + (wmHeight * absCos);
        const stepX = rotatedTileWidth * (1 + WATERMARK_STYLE.gapXRatio);
        const stepY = rotatedTileHeight * (1 + WATERMARK_STYLE.gapYRatio);
        const drawMargin = Math.max(rotatedTileWidth, rotatedTileHeight) + Math.max(stepX, stepY);
        const startX = -drawMargin + (stepX * WATERMARK_STYLE.offsetXRatio);
        const startY = -drawMargin + (stepY * WATERMARK_STYLE.offsetYRatio);

        ctx.imageSmoothingEnabled = true;
        ctx.globalAlpha = WATERMARK_STYLE.opacity;

        let row = 0;
        for (let y = startY; y < canvas.height + drawMargin; y += stepY) {
          const rowOffset = WATERMARK_STYLE.staggerRows && (row % 2 === 1) ? stepX / 2 : 0;

          for (let x = startX + rowOffset; x < canvas.width + drawMargin; x += stepX) {
            const centerX = x + (wmWidth / 2);
            const centerY = y + (wmHeight / 2);

            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(angleRad);
            ctx.drawImage(watermark, -wmWidth / 2, -wmHeight / 2, wmWidth, wmHeight);
            ctx.restore();
          }

          row += 1;
        }

        ctx.globalAlpha = 1;

        const imgData = canvas.toDataURL("image/jpeg", PDF_OUTPUT_STYLE.imageQuality);

        if (pageNum === 1) {
          pdf = new jsPDF({
            orientation: viewport.width > viewport.height ? "landscape" : "portrait",
            unit: "px",
            format: [canvas.width, canvas.height],
            compress: true
          });
        } else {
          pdf.addPage([canvas.width, canvas.height]);
        }

        pdf.addImage(
          imgData,
          PDF_OUTPUT_STYLE.imageType,
          0,
          0,
          canvas.width,
          canvas.height,
          undefined,
          PDF_OUTPUT_STYLE.imageCompression
        );
      }

      setProgress(88, "Menyusun PDF hasil watermark...");
      const blob = pdf.output("blob");

      const formData = new FormData();
      formData.append("pdf", blob, "temp.pdf");
      formData.append("password", password);
      formData.append("filename", originalFileName);

      setProgress(94, "Mengirim file ke server untuk enkripsi...");
      const res = await fetch("encrypt.php", {
        method: "POST",
        body: formData
      });

      if (!res.ok) {
        const text = await res.text();
        throw new Error(text || "Server Error");
      }

      setProgress(98, "Menerima hasil enkripsi...");
      const encryptedBlob = await res.blob();

      const a = document.createElement("a");
      a.href = URL.createObjectURL(encryptedBlob);
      a.download = `${originalFileName}_wm.pdf`;
      a.click();

      setProgress(100, "Selesai. File berhasil diunduh.");
    } catch (err) {
      alert("Error: " + err.message);
      console.error(err);
      progressText.textContent = "Proses gagal.";
    } finally {
      if (pdfDoc) {
        downloadBtn.disabled = false;
      }
    }
  });
</script>

</html>
