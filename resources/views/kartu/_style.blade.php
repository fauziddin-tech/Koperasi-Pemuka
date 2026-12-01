<style>
/* Kartu ukuran ID-1 (KTP/ATM): 85,6 x 54 mm */
.kartu { width: 85.6mm; height: 54mm; border-radius: 3.2mm; overflow: hidden; position: relative; background: #fff; color: #17201c;
  font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; display: flex; flex-direction: column;
  box-shadow: 0 0 0 .2mm #c9d3ce; -webkit-print-color-adjust: exact; print-color-adjust: exact; break-inside: avoid; }
.kartu .k-head { background: linear-gradient(120deg, #12382a, #1f7a55); color: #fff; padding: 2.6mm 3.4mm 2.2mm; display: flex; align-items: center; gap: 2.2mm; }
.kartu .k-logo { width: 7.5mm; height: 7.5mm; border-radius: 1.6mm; background: rgba(255,255,255,.16); display: grid; place-items: center; font-size: 4.4mm; flex: none; }
.kartu .k-logo.has-img { width: 9mm; height: 9mm; background: #fff; padding: .6mm; }
.kartu .k-logo.has-img img { width: 100%; height: 100%; object-fit: contain; display: block; }
.kartu .k-org { font-weight: 700; font-size: 7.4pt; line-height: 1.15; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.kartu .k-title { font-size: 5.6pt; letter-spacing: .14em; opacity: .85; margin-top: .4mm; }
.kartu .k-body { flex: 1; display: flex; align-items: center; gap: 2.2mm; padding: 1.6mm 3mm 0; min-height: 0; }
.kartu .k-foto { width: 16.5mm; height: 22mm; flex: none; border-radius: 1.4mm; overflow: hidden; background: #e5f3ec; border: .25mm solid #cfdcd5; display: grid; place-items: center; }
.kartu .k-foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
.kartu .k-foto span { font-weight: 800; font-size: 13pt; color: #1f7a55; }
.kartu .k-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .9mm; }
.kartu .k-nama { font-weight: 800; font-size: 8.6pt; line-height: 1.1; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; text-transform: uppercase; }
.kartu .k-no { font-family: ui-monospace, Consolas, monospace; font-size: 8.4pt; font-weight: 700; color: #1f7a55; letter-spacing: .04em; }
.kartu .k-row { font-size: 6pt; color: #4a5751; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kartu .k-row b { color: #17201c; font-weight: 600; }
.kartu .k-qr { width: 17mm; flex: none; text-align: center; }
.kartu .k-qr svg { width: 17mm; height: 17mm; display: block; }
.kartu .k-qr small { display: block; font-size: 4.6pt; color: #6b7872; margin-top: .3mm; line-height: 1.1; }
.kartu .k-side { width: 21mm; flex: none; align-self: stretch; display: flex; flex-direction: column; align-items: center; justify-content: space-between; padding-bottom: .4mm; }
.kartu .k-qr-sm { width: 14mm; }
.kartu .k-qr-sm svg { width: 14mm; height: 14mm; }
.kartu .k-qr-sm small { font-size: 4.2pt; margin-top: .1mm; white-space: nowrap; }
.kartu .k-ttd { width: 21mm; text-align: center; line-height: 1.1; }
.kartu .k-ttd-jab { font-size: 4.6pt; color: #4a5751; }
.kartu .k-ttd-img { height: 6.6mm; display: flex; align-items: center; justify-content: center; }
.kartu .k-ttd-img img { max-height: 6.6mm; max-width: 21mm; object-fit: contain; display: block; }
.kartu .k-ttd-nama { font-size: 4.8pt; font-weight: 700; border-top: .2mm solid #8a9a92; padding-top: .3mm; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kartu .k-foot { font-size: 5pt; color: #6b7872; padding: 1mm 3.4mm 1.8mm; border-top: .2mm solid #e3e9e6; margin-top: 1.2mm; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kartu .k-stamp { position: absolute; right: 22mm; top: 21mm; transform: rotate(-14deg); border: .6mm solid #b4321f; color: #b4321f; font-weight: 800; font-size: 9pt; padding: .4mm 2mm; border-radius: 1mm; opacity: .85; }
</style>
