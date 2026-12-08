<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') : '' ?>">
    <title>ระบบสแกนรับชำระเงิน | Admin DIGIT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Kanit', 'sans-serif'] } } } }
    </script>
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800 flex flex-col">

    <!-- Topbar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-40 h-16 flex items-center px-4 md:px-8 shadow-sm">
        <a href="./" class="flex items-center gap-2 text-slate-500 hover:text-slate-800 transition-colors mr-6">
            <i class="ph-bold ph-arrow-left"></i> กลับ
        </a>
        <div class="font-light text-lg text-slate-800 flex items-center gap-2">
            <i class="ph-fill ph-barcode text-blue-600 text-2xl"></i> ระบบสแกนรับชำระเงิน
        </div>
    </nav>

    <div class="flex-1 max-w-3xl w-full mx-auto px-4 py-8 flex flex-col items-center">
        
        <!-- Scanner Input Area -->
        <div class="w-full bg-white rounded-2xl shadow-sm border border-slate-200 p-8 text-center mb-6 relative">
            <div class="w-20 h-20 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center text-4xl mx-auto mb-4">
                <i class="ph-bold ph-scan"></i>
            </div>
            <h2 class="text-xl font-light text-slate-800 mb-2">พร้อมรับการสแกน</h2>
            <p class="text-slate-500 text-sm mb-6">ใช้ปืนยิงบาร์โค้ดสแกนที่ใบเสร็จ หรือเปิดกล้องเพื่อสแกนผ่านมือถือ</p>
            
            <form id="scanForm" class="max-w-md mx-auto relative mb-4">
                <i class="ph-bold ph-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xl"></i>
                <input type="text" id="scannerInput" autocomplete="off" autofocus placeholder="คลิกที่นี่ก่อนใช้ปืนสแกน..." 
                       class="w-full bg-slate-50 border-2 border-slate-200 rounded-xl py-4 pl-12 pr-4 text-center text-xl font-light text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white transition-all uppercase">
            </form>

            <!-- Camera Toggle Button -->
            <button id="btnToggleCamera" type="button" class="mx-auto flex items-center justify-center gap-2 text-blue-600 font-light bg-blue-50 hover:bg-blue-100 px-6 py-3 rounded-full transition-colors">
                <i class="ph-fill ph-camera text-xl"></i> สแกนผ่านกล้องมือถือ
            </button>
            
            <!-- Camera Preview Fullscreen Modal -->
            <div id="cameraContainer" class="hidden fixed inset-0 z-[100] bg-black flex flex-col">
                <style>
                    #reader { width: 100%; height: 100%; position: absolute; inset: 0; }
                    #reader video { object-fit: cover !important; width: 100% !important; height: 100% !important; }
                    #reader-scan-region { position: absolute; inset: 0; width: 100%; height: 100%; }
                </style>
                
                <!-- Scanner Viewport -->
                <div class="relative flex-1 w-full h-full overflow-hidden">
                    <div id="reader"></div>
                    
                    <!-- Red Vertical Laser Line -->
                    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[1px] h-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] z-[105]"></div>
                </div>

                <!-- Top UI -->
                <div class="absolute top-0 left-0 w-full p-6 flex items-start justify-between z-[110] bg-gradient-to-b from-black/80 to-transparent pb-16">
                    <button type="button" id="btnCloseCamera" class="text-white text-lg flex items-center gap-2 drop-shadow-md transition-opacity hover:opacity-75">
                        ย้อนกลับ
                    </button>
                    <!-- Visual mock of flash icon for aesthetic match -->
                    <div class="w-10 h-10 rounded-full border-2 border-white text-white flex items-center justify-center backdrop-blur-sm bg-black/20">
                        <i class="ph-fill ph-lightning text-xl"></i>
                    </div>
                </div>

                <!-- Bottom UI -->
                <div class="absolute bottom-0 left-0 w-full z-[110]">
                    <!-- Image picker icon mock -->
                    <div class="w-full flex justify-end px-6 mb-6">
                        <div class="w-12 h-12 rounded-full border-2 border-white text-white flex items-center justify-center backdrop-blur-sm bg-black/20">
                            <i class="ph-bold ph-image text-2xl"></i>
                        </div>
                    </div>
                    <!-- Instruction Bar -->
                    <div class="w-full bg-black/70 backdrop-blur-md text-white text-center py-4 text-sm font-light border-t border-white/10">
                        ให้ตำแหน่ง QR code หรือบาร์โค้ดอยู่ตรงกลางภาพ
                    </div>
                </div>
            </div>

            <div id="scanStatus" class="mt-4 text-sm font-light h-5"></div>
        </div>

        <!-- Result Card (Hidden by default) -->
        <div id="resultCard" class="w-full bg-white rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.08)] border border-slate-100 overflow-hidden hidden transition-all duration-300 transform scale-95 opacity-0">
            <!-- Header -->
            <div id="resultHeader" class="px-6 py-5 flex items-center justify-between text-white bg-slate-800">
                <div class="font-light text-xl flex items-center gap-2"><i class="ph-bold ph-receipt"></i> <span id="r_order_no" class="tracking-wide">ORD-XX-XXXX</span></div>
                <div id="r_status_badge" class="px-3.5 py-1.5 text-xs font-light rounded-full bg-white/25 shadow-sm backdrop-blur-sm">รอรับเงิน</div>
            </div>
            
            <!-- Details -->
            <div class="p-6 md:p-8">
                <!-- Student Info Card -->
                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100 flex items-start gap-4 mb-6">
                    <div class="w-14 h-14 rounded-full bg-white shadow-sm border border-slate-200 flex items-center justify-center text-2xl text-slate-400 shrink-0"><i class="ph-fill ph-user"></i></div>
                    <div>
                        <div class="text-xs text-slate-500 font-light mb-1 uppercase tracking-wide">ข้อมูลนักศึกษา</div>
                        <div class="text-xl font-light text-slate-800 tracking-tight" id="r_student_name">ชื่อ นามสกุล</div>
                        <div class="text-sm text-slate-600 mt-1 font-light" id="r_student_major">รหัสนักศึกษา / สาขา</div>
                    </div>
                </div>

                <!-- Shirts Grid -->
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-white p-5 rounded-2xl border-2 border-slate-100 shadow-[0_2px_10px_-3px_rgba(0,0,0,0.05)] relative overflow-hidden group hover:border-blue-200 transition-colors">
                        <i class="ph-fill ph-t-shirt absolute -right-4 -bottom-4 text-7xl text-slate-50 opacity-50 group-hover:text-blue-50 transition-colors"></i>
                        <div class="relative z-10">
                            <div class="text-[11px] text-slate-500 font-light mb-1 uppercase tracking-widest">โปโลคณะ</div>
                            <div class="font-light text-slate-800 text-xl" id="r_polo_detail">Size M x 1</div>
                        </div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border-2 border-slate-100 shadow-[0_2px_10px_-3px_rgba(0,0,0,0.05)] relative overflow-hidden group hover:border-purple-200 transition-colors">
                        <i class="ph-fill ph-t-shirt absolute -right-4 -bottom-4 text-7xl text-slate-50 opacity-50 group-hover:text-purple-50 transition-colors"></i>
                        <div class="relative z-10">
                            <div class="text-[11px] text-slate-500 font-light mb-1 uppercase tracking-widest">เสื้อกิจกรรม</div>
                            <div class="font-light text-slate-800 text-xl" id="r_activity_detail">Size M x 1</div>
                        </div>
                    </div>
                </div>

                <!-- Total Amount Block -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100/50 rounded-2xl p-6 flex items-center justify-between mb-8 shadow-inner">
                    <div>
                        <div class="text-blue-800 font-light tracking-wide">ยอดที่ต้องชำระ</div>
                        <a id="r_receipt_link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs text-blue-600 hover:text-blue-800 font-medium mt-1">
                            <i class="ph-bold ph-printer"></i> ดูใบเสร็จ (บิล PDF)
                        </a>
                    </div>
                    <div class="text-5xl font-light text-blue-700 tracking-tight" id="r_total">฿500</div>
                </div>

                <!-- Action Area -->
                <div id="actionArea" class="hidden">
                    <div id="paymentDateWrapper" class="mb-6">
                        <label class="block text-sm font-light text-slate-700 mb-2">ระบุวันที่ชำระเงิน <span class="text-xs font-normal text-slate-500 ml-1">(อ้างอิงสลิปโอนเงิน / วันจ่ายสด)</span></label>
                        <div class="relative">
                            <i class="ph-fill ph-calendar-blank absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xl"></i>
                            <input type="date" id="input_payment_date" value="<?= date('Y-m-d') ?>" class="w-full bg-white border-2 border-slate-200 rounded-xl pl-12 pr-4 py-3.5 focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all text-slate-800 font-light shadow-sm">
                        </div>
                    </div>

                    <button type="button" id="btnMarkPaid" onclick="updateStatus('paid')" class="w-full bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-400 hover:to-green-400 text-white font-light py-4 rounded-xl text-lg flex items-center justify-center gap-2 shadow-[0_8px_20px_-6px_rgba(16,185,129,0.5)] transition-all transform hover:-translate-y-0.5 active:translate-y-0">
                        <i class="ph-bold ph-check-circle text-2xl"></i> ยืนยันการรับเงิน 
                    </button>
                    <p class="text-center text-slate-400 text-[11px] font-light mt-4 uppercase tracking-widest"><i class="ph-fill ph-info"></i> ระบบจะเปลี่ยนสถานะเป็น "ชำระแล้ว"</p>
                </div>
                
                <!-- Complete State Card -->
                <div id="actionComplete" class="hidden text-center py-6 px-6 bg-emerald-50 rounded-2xl border border-emerald-100">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-3 shadow-sm">
                        <i class="ph-bold ph-check"></i>
                    </div>
                    <div class="text-emerald-700 font-light text-xl mb-1">สถานะ: <span id="c_status_name">ชำระแล้ว</span></div>
                    <div id="c_payment_date" class="text-emerald-600 text-sm font-light opacity-80">
                        <!-- Date will go here -->
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Audio for feedback -->
    <audio id="soundSuccess" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>
    <audio id="soundError" src="https://assets.mixkit.co/active_storage/sfx/2955/2955-preview.mp3" preload="auto"></audio>

    <script>
        const input = document.getElementById('scannerInput');
        const form = document.getElementById('scanForm');
        const statusMsg = document.getElementById('scanStatus');
        const card = document.getElementById('resultCard');
        
        let currentOrderId = null;

        // Force focus on input when clicking anywhere outside the card
        document.addEventListener('click', (e) => {
            if(!card.contains(e.target)) {
                input.focus();
            }
        });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const val = input.value.trim().toUpperCase();
            if(!val) return;
            
            // Do not clear the input so the user can verify the scanned code.
            // Instead, select the text so the next scan will overwrite it automatically.
            input.select();
            
            statusMsg.innerHTML = '<span class="text-blue-500"><i class="ph-bold ph-spinner animate-spin inline-block"></i> กำลังค้นหาข้อมูล...</span>';
            hideCard();

            const formData = new FormData();
            formData.append('action', 'fetch_order');
            formData.append('order_no', val);

            fetch('scanner.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        playSound('success');
                        statusMsg.innerHTML = '<span class="text-green-500"><i class="ph-bold ph-check"></i> ค้นพบข้อมูล</span>';
                        showOrderData(data.order);
                    } else {
                        playSound('error');
                        statusMsg.innerHTML = `<span class="text-red-500"><i class="ph-bold ph-warning"></i> ${data.message}</span>`;
                    }
                }).catch(err => {
                    playSound('error');
                    statusMsg.innerHTML = '<span class="text-red-500"><i class="ph-bold ph-warning"></i> ขัดข้อง ไม่สามารถเชื่อมต่อฐานข้อมูลได้</span>';
                });
        });

        function showOrderData(order) {
            currentOrderId = order.id;
            
            document.getElementById('r_order_no').innerText = order.order_no;
            document.getElementById('r_student_name').innerText = `${order.first_name} ${order.last_name}`;
            document.getElementById('r_student_major').innerText = `${order.student_id} / ${order.major} (${order.program_type})`;
            
            let poloTxt = order.polo_qty > 0 ? `Size ${order.polo_size} x ${order.polo_qty}` : 'ไม่รับ';
            document.getElementById('r_polo_detail').innerText = poloTxt;
            
            let actTxt = order.activity_qty > 0 ? `Size ${order.activity_size} x ${order.activity_qty}` : 'ไม่รับ';
            document.getElementById('r_activity_detail').innerText = actTxt;
            
            document.getElementById('r_total').innerText = '฿' + Number(order.total_amount).toLocaleString();
            document.getElementById('r_receipt_link').href = '../../shirt_order.php?student_id=' + encodeURIComponent(order.student_id);

            const statusColors = {
                'pending_payment': 'bg-gradient-to-r from-amber-500 to-orange-500 shadow-orange-500/20',
                'paid': 'bg-gradient-to-r from-emerald-500 to-green-500 shadow-green-500/20',
                'producing': 'bg-gradient-to-r from-blue-500 to-indigo-500 shadow-blue-500/20',
                'ready': 'bg-gradient-to-r from-purple-500 to-indigo-500 shadow-purple-500/20',
                'completed': 'bg-gradient-to-r from-slate-500 to-slate-600 shadow-slate-500/20',
                'cancelled': 'bg-gradient-to-r from-red-500 to-rose-500 shadow-red-500/20'
            };
            const statusNames = {
                'pending_payment': 'รอรับเงิน',
                'paid': 'ชำระแล้ว',
                'producing': 'กำลังผลิต',
                'ready': 'พร้อมรับ',
                'completed': 'รับชุดแล้ว',
                'cancelled': 'ยกเลิก'
            };

            const header = document.getElementById('resultHeader');
            header.className = `px-6 py-5 flex items-center justify-between text-white shadow-md ${statusColors[order.status] || 'bg-slate-800'}`;
            document.getElementById('r_status_badge').innerText = statusNames[order.status] || order.status;

            const actionArea = document.getElementById('actionArea');
            const actionComplete = document.getElementById('actionComplete');
            const paymentDateWrapper = document.getElementById('paymentDateWrapper');
            
            if(order.status === 'pending_payment') {
                actionArea.style.display = 'block';
                paymentDateWrapper.style.display = 'block';
                actionComplete.classList.add('hidden');
                
                // Set button to Mark as Paid
                const btn = document.getElementById('btnMarkPaid');
                btn.className = "w-full bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-400 hover:to-green-400 text-white font-light py-4 rounded-xl text-lg flex items-center justify-center gap-2 shadow-[0_8px_20px_-6px_rgba(16,185,129,0.5)] transition-all transform hover:-translate-y-0.5 active:translate-y-0";
                btn.innerHTML = '<i class="ph-bold ph-check-circle text-2xl"></i> ยืนยันการรับเงิน';
                btn.onclick = () => updateStatus('paid');
                btn.nextElementSibling.innerHTML = '<i class="ph-fill ph-info"></i> ระบบจะเปลี่ยนสถานะเป็น "ชำระแล้ว"';

            } else if(order.status === 'paid' || order.status === 'ready') {
                actionArea.style.display = 'block';
                paymentDateWrapper.style.display = 'none';
                actionComplete.classList.add('hidden');
                
                // Maybe option to mark as completed (received shirt)
                const btn = document.getElementById('btnMarkPaid');
                btn.className = "w-full bg-gradient-to-r from-slate-700 to-slate-900 hover:from-slate-600 hover:to-slate-800 text-white font-light py-4 rounded-xl text-lg flex items-center justify-center gap-2 shadow-[0_8px_20px_-6px_rgba(15,23,42,0.5)] transition-all transform hover:-translate-y-0.5 active:translate-y-0 mt-2";
                btn.innerHTML = '<i class="ph-bold ph-package text-2xl"></i> ยืนยันการมอบชุด';
                btn.onclick = () => updateStatus('completed');
                btn.nextElementSibling.innerHTML = '<i class="ph-fill ph-info"></i> มอบชุดเสร็จสิ้น ระบบจะเปลี่ยนสถานะเป็น "รับชุดแล้ว"';
                
            } else {
                actionArea.style.display = 'none';
                actionComplete.classList.remove('hidden');
                document.getElementById('c_status_name').innerText = statusNames[order.status];
                
                const cpd = document.getElementById('c_payment_date');
                if (order.status === 'completed' || order.status === 'paid') {
                    cpd.innerHTML = order.payment_date ? `<i class="ph-fill ph-calendar-check"></i> วันที่ชำระเงิน: ${order.payment_date}` : '';
                } else {
                    cpd.innerHTML = '';
                }
            }

            // Reveal Card
            card.classList.remove('hidden', 'scale-95', 'opacity-0');
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            
            // Refocus input for next scan
            setTimeout(() => input.focus(), 500);
        }

        function hideCard() {
            card.classList.add('hidden');
        }

        function updateStatus(newStatus) {
            if(!currentOrderId) return;
            
            const statusLabel = newStatus === 'paid' ? 'รับชำระเงิน' : 'ส่งมอบชุด';
            if(!confirm(`ยืนยันการ ${statusLabel} สำหรับรายการนี้ ใช่หรือไม่?`)) {
                return;
            }
            
            const btn = document.getElementById('btnMarkPaid');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังบันทึก...';
            btn.disabled = true;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('order_id', currentOrderId);
            formData.append('status', newStatus);
            if (csrfToken) formData.append('csrf_token', csrfToken);
            
            if (newStatus === 'paid') {
                formData.append('payment_date', document.getElementById('input_payment_date').value);
            }

            fetch('scanner.php', {
                method: 'POST',
                headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        playSound('success');
                        document.getElementById('actionArea').style.display = 'none';
                        const comp = document.getElementById('actionComplete');
                        comp.classList.remove('hidden');
                        document.getElementById('c_status_name').innerText = newStatus === 'paid' ? 'ชำระแล้ว' : 'รับชุดแล้ว';
                        
                        if (newStatus === 'paid') {
                            const d = document.getElementById('input_payment_date').value;
                            document.getElementById('c_payment_date').innerHTML = `<i class="ph-fill ph-calendar-check"></i> วันที่ชำระเงิน: ${d}`;
                        }
                        
                        // Update header color visually
                        const header = document.getElementById('resultHeader');
                        const newColor = newStatus === 'paid' ? 'bg-gradient-to-r from-emerald-500 to-green-500 shadow-green-500/20' : 'bg-gradient-to-r from-slate-500 to-slate-600 shadow-slate-500/20';
                        header.className = `px-6 py-5 flex items-center justify-between text-white shadow-md ${newColor}`;
                        document.getElementById('r_status_badge').innerText = newStatus === 'paid' ? 'ชำระแล้ว' : 'รับชุดแล้ว';
                        
                        // Refocus input
                        setTimeout(() => input.focus(), 500);
                    } else {
                        alert(data.message);
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }
                }).catch(err => {
                    alert('เกิดข้อผิดพลาดในการอัปเดต');
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                });
        }

        function playSound(type) {
            try {
                const audio = document.getElementById(type === 'success' ? 'soundSuccess' : 'soundError');
                audio.currentTime = 0;
                audio.play().catch(e => console.log('Audio play prevented', e));
            } catch(e) {}
        }

        // Camera Scanner Logic
        let html5QrCode = null;
        let isCameraOpen = false;
        
        function closeCamera() {
            const container = document.getElementById('cameraContainer');
            if (html5QrCode && isCameraOpen) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    container.classList.add('hidden');
                    isCameraOpen = false;
                    resetBtn();
                    setTimeout(() => document.getElementById('scannerInput').focus(), 500);
                }).catch(err => {
                    console.log(err);
                    container.classList.add('hidden');
                    isCameraOpen = false;
                    resetBtn();
                });
            } else {
                container.classList.add('hidden');
                isCameraOpen = false;
                resetBtn();
            }
        }

        document.getElementById('btnCloseCamera').addEventListener('click', closeCamera);

        document.getElementById('btnToggleCamera').addEventListener('click', function() {
            const container = document.getElementById('cameraContainer');
            
            if (!isCameraOpen) {
                container.classList.remove('hidden');
                this.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-xl"></i> กำลังเปิดกล้อง...';
                this.disabled = true;
                this.classList.replace('bg-blue-50', 'bg-slate-100');
                this.classList.replace('text-blue-600', 'text-slate-600');
                
                html5QrCode = new Html5Qrcode("reader");
                
                const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                    document.getElementById('scannerInput').value = decodedText;
                    
                    html5QrCode.stop().then(() => {
                        html5QrCode.clear();
                        container.classList.add('hidden');
                        isCameraOpen = false;
                        resetBtn();
                        
                        // Trigger form submission
                        document.getElementById('scanForm').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                    }).catch(err => console.log(err));
                };
                
                // Adjust qrbox size dynamically to be a standard square
                const config = { 
                    fps: 15, 
                    qrbox: function(viewfinderWidth, viewfinderHeight) {
                        const minEdge = Math.min(viewfinderWidth, viewfinderHeight);
                        return {
                            width: minEdge * 0.7,
                            height: minEdge * 0.7
                        };
                    }
                };
                
                html5QrCode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback)
                .then(() => {
                    // Camera opened successfully
                    isCameraOpen = true;
                    this.disabled = false;
                })
                .catch((err) => {
                    alert("ไม่สามารถเปิดกล้องได้ กรุณาตรวจสอบการอนุญาตการใช้กล้อง (Permissions)");
                    container.classList.add('hidden');
                    isCameraOpen = false;
                    this.disabled = false;
                    resetBtn();
                });
                
            }
        });
        
        function resetBtn() {
            const btn = document.getElementById('btnToggleCamera');
            btn.innerHTML = '<i class="ph-fill ph-camera text-xl"></i> สแกนผ่านกล้องมือถือ';
            btn.disabled = false;
            btn.classList.remove('bg-red-50', 'text-red-600', 'hover:bg-red-100', 'bg-slate-100', 'text-slate-600');
            btn.classList.add('bg-blue-50', 'text-blue-600', 'hover:bg-blue-100');
        }
    </script>
</body>
</html>
