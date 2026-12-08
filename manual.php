<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

$pageTitle = "คู่มือการใช้งานระบบดิจิทัลนักศึกษา (DIGIT.CRRU) - " . (getenv('APP_NAME') ?: 'DIGIT System');

/**
 * ==============================================================================
 * MANUAL TOPICS REGISTRY (DATA-DRIVEN & FULLY AUTOMATIC)
 * ==============================================================================
 * หากต้องการแก้ไขเนื้อหา หรือ "เพิ่มหัวข้อใหม่" เพียงเพิ่มข้อมูลลงใน Array นี้
 * ระบบจะดำเนินการ "ปรับสารบัญ (TOC), ลำดับหมายเลขหัวข้อ, ระบบค้นหา (Live Search)
 * และ ScrollSpy ให้อัตโนมัติทั้งหมด 100%" โดยไม่ต้องแก้ไข HTML ซ้ำซ้อน
 * ==============================================================================
 */
$manualTopics = [
    [
        'id' => 'auth',
        'title' => 'การเข้าสู่ระบบและการยืนยันตัวตน',
        'en_title' => 'Authentication & Single Sign-On',
        'icon' => 'ph-fill ph-sign-in',
        'badge' => 'Core Access',
        'badge_color' => 'bg-orange-100 text-[#f15927] dark:bg-orange-950/60 dark:text-orange-400',
        'summary' => 'ขั้นตอนการเข้าใช้งานระบบ DIGIT.CRRU ด้วยรหัสนักศึกษา และการยืนยันตัวตนผ่านแอปพลิเคชันดิจิทัลภาครัฐ',
        'quick_links' => [
            ['label' => 'เข้าสู่ระบบหน้าหลัก', 'url' => '', 'icon' => 'ph-bold ph-sign-in']
        ],
        'subsections' => [
            [
                'title' => 'การเข้าสู่ระบบด้วยรหัสนักศึกษา (Student ID Single Sign-On)',
                'content' => 'ระบบกิจกรรมและบริการดิจิทัล DIGIT ออกแบบมาให้เข้าถึงได้สะดวกรวดเร็วโดยไม่ต้องจดจำรหัสผ่านซับซ้อน:
• ไปที่หน้าหลัก (Home) หรือคลิกปุ่ม "เข้าสู่ระบบ" ที่มุมขวาบนของแถบเมนู
• ป้อน <strong>รหัสนักศึกษา 11 หลัก</strong> ของคุณ (เช่น 69XXXXXXXXX)
• ระบบจะตรวจสอบความถูกต้องกับฐานข้อมูลนักศึกษาของคณะโดยตรง เมื่อยืนยันตัวตนสำเร็จจะเข้าสู่หน้าจอ Dashboard ทันที',
                'callout' => [
                    'type' => 'info',
                    'title' => 'คำแนะนำด้านความปลอดภัย',
                    'text' => 'หากใช้งานบนเครื่องคอมพิวเตอร์สาธารณะหรือห้องปฏิบัติการ กรุณากด "ออกจากระบบ (Sign Out)" ทุกครั้งหลังเสร็จสิ้นการใช้งาน เพื่อป้องกันผู้อื่นเข้าถึงข้อมูลส่วนตัว'
                ]
            ],
            [
                'title' => 'การยืนยันตัวตนทางดิจิทัลและความปลอดภัย (Digital Security & Verification)',
                'content' => 'สำหรับบริการที่ต้องการระดับความปลอดภัยขั้นสูง เช่น การแก้ไขข้อมูลทำเนียบศิษย์เก่า หรือการร้องเรียนอุทธรณ์ผลการเรียน:
• ระบบรองรับการยืนยันตัวตนผ่านรหัสนักศึกษา/อีเมลมหาวิทยาลัย และรหัสผ่าน พร้อมระบบรหัส OTP (One-Time Password) ผ่านอีเมลที่ลงทะเบียนไว้
• ช่วยยืนยันว่าผู้ดำเนินการคือเจ้าของบัญชีตัวจริง ป้องกันการปลอมแปลงตัวตนและสอดคล้องตามมาตรฐาน พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)',
                'callout' => null
            ],
            [
                'title' => 'กรณีพบปัญหาในการเข้าสู่ระบบ',
                'content' => 'หากระบบแจ้งเตือนว่า "ไม่พบรหัสนักศึกษา" หรือไม่สามารถเข้าใช้งานได้:
• ตรวจสอบให้แน่ใจว่าพิมพ์รหัสนักศึกษาถูกต้องครบทั้ง 11 หลัก และไม่มีการเว้นวรรค
• นักศึกษาเข้าใหม่หรือโอนย้ายหลักสูตร อาจอยู่ระหว่างการซิงค์ข้อมูลกับสำนักส่งเสริมวิชาการ
• สามารถติดต่อเจ้าหน้าที่งานพัฒนานักศึกษา คณะเทคโนโลยีดิจิทัล เพื่อตรวจสอบและเปิดสิทธิ์ในระบบได้ทันที',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'news-notif',
        'title' => 'ข่าวสารและการแจ้งเตือนแบบเรียลไทม์',
        'en_title' => 'Announcements & Push Notifications',
        'icon' => 'ph-fill ph-bell-ringing',
        'badge' => 'Realtime',
        'badge_color' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400',
        'summary' => 'ช่องทางติดตามข่าวสาร ประกาศกำหนดการด่วน และระบบแจ้งเตือนผ่านเบราว์เซอร์',
        'quick_links' => [
            ['label' => 'ดูกระดานข่าวสาร', 'url' => 'news.php', 'icon' => 'ph-bold ph-newspaper']
        ],
        'subsections' => [
            [
                'title' => 'กระดานข่าวสารและประกาศสำคัญ (Faculty Announcements)',
                'content' => 'ติดตามข้อมูลความเคลื่อนไหว กิจกรรมเสริมทักษะวิชาชีพ และทุนการศึกษาได้ที่หน้าแรก:
• <strong>ข่าวเด่นและข่าวด่วน:</strong> ประกาศสำคัญจากคณบดีและอาจารย์ประจำหลักสูตร เช่น วันสอบกลางภาค กำหนดการลงทะเบียน
• <strong>ปฏิทินกิจกรรม:</strong> วัน เวลา สถานที่ และจำนวนชั่วโมงกิจกรรมที่จะได้รับเมื่อเข้าร่วม',
                'callout' => null
            ],
            [
                'title' => 'การเปิดรับการแจ้งเตือนแบบพุช (Web Push Notifications)',
                'content' => 'เมื่อเข้าใช้งานระบบครั้งแรก เบราว์เซอร์จะแสดงหน้าต่างขออนุญาตส่งการแจ้งเตือน (OneSignal Web Push):
• แนะนำให้คลิก <strong>"อนุญาต (Allow)"</strong> เพื่อรับแจ้งเตือนทันทีเมื่อ:
  - มีการเปิดรับสมัครกิจกรรมใหม่
  - การเช็คชื่อเข้าร่วมกิจกรรมได้รับการอนุมัติ
  - ผลการพิจารณาคำร้องอุทธรณ์/ข้อร้องเรียนมีความคืบหน้า',
                'callout' => [
                    'type' => 'info',
                    'title' => 'การจัดการสิทธิ์การแจ้งเตือน',
                    'text' => 'หากเผลอกดบล็อก สามารถคลิกที่ไอคอนแม่กุญแจหน้ารายการ URL ของเบราว์เซอร์ เพื่อเปลี่ยนสิทธิ์ "การแจ้งเตือน" เป็น "อนุญาต" ได้ทุกเวลา'
                ]
            ]
        ]
    ],
    [
        'id' => 'activities-checkin',
        'title' => 'กิจกรรมและการเช็คชื่อเข้าร่วมหน้างาน',
        'en_title' => 'GPS & QR Attendance System',
        'icon' => 'ph-fill ph-qr-code',
        'badge' => 'GPS/QR',
        'badge_color' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400',
        'summary' => 'ระบบสแกน QR Code บันทึกเวลาเข้าร่วมกิจกรรม พร้อมตรวจสอบพิกัดสถานที่จัดงานจริง (Geofencing)',
        'quick_links' => [
            ['label' => 'ดูกิจกรรมที่เปิดเช็กชื่อหน้าแรก', 'url' => '', 'icon' => 'ph-bold ph-camera']
        ],
        'subsections' => [
            [
                'title' => 'การสแกน QR Code หน้างาน (Walk-in Attendance)',
                'content' => 'ระบบบันทึกเวลาเข้าร่วมงานผ่านมือถือโดยไม่ต้องเข้าแถวเซ็นชื่อในกระดาษ:
1. เดินทางไปยังสถานที่จัดกิจกรรมตามวันและเวลาที่กำหนด
2. เปิดเมนู <strong>"เช็คชื่อกิจกรรม"</strong> จากแถบเมนูด้านบนหรือไอคอนบนมือถือ
3. ยินยอมให้เบราว์เซอร์เข้าถึง <strong>กล้อง (Camera)</strong> และ <strong>ตำแหน่งที่ตั้ง (GPS Location)</strong>
4. ส่องกล้องไปที่แผ่นป้าย <strong>QR Code เช็คชื่อ</strong> ที่เจ้าหน้าที่เตรียมไว้หน้าจุดลงทะเบียน
5. ระบบจะตรวจสอบพิกัดว่าคุณอยู่ในพื้นที่จัดงานจริง และทำการบันทึกเวลาเช็คชื่อสำเร็จทันที',
                'callout' => [
                    'type' => 'warning',
                    'title' => 'ข้อกำหนดการตรวจสอบพิกัด GPS (Geofence Validation)',
                    'text' => 'คุณต้องเปิดระบบ GPS/Location บนสมาร์ตโฟน และอยู่ภายในรัศมีที่ผู้จัดกิจกรรมกำหนด ระบบจะไม่อนุญาตให้เช็คชื่อหากอยู่นอกพื้นที่จัดงาน'
                ]
            ],
            [
                'title' => 'กรณีสแกนกล้องไม่ได้ (การใช้รหัส PIN สำรอง)',
                'content' => 'หากกล้องสมาร์ตโฟนไม่สามารถโฟกัส QR Code ได้ หรือระบบปฏิบัติการไม่รองรับกล้องบนเบราว์เซอร์:
• ให้กดเลือกแท็บ <strong>"กรอกรหัส PIN สำรอง"</strong>
• สอบถามรหัส PIN 6 หลักจากเจ้าหน้าที่ประจำจุดลงทะเบียนหน้างาน
• กรอกรหัส PIN และกดยืนยันเพื่อบันทึกการเช็คชื่อเข้ากิจกรรมได้เช่นเดียวกัน',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'evaluations',
        'title' => 'การทำแบบประเมินและสะสมหน่วยกิตกิจกรรม',
        'en_title' => 'Evaluation & Credit System',
        'icon' => 'ph-fill ph-clipboard-text',
        'badge' => 'Auto Credit',
        'badge_color' => 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400',
        'summary' => 'ขั้นตอนการประเมินความพึงพอใจเพื่อปลดล็อกหน่วยกิตชั่วโมงกิจกรรมและรับเกียรติบัตร',
        'quick_links' => [
            ['label' => 'ดูกิจกรรมของฉัน', 'url' => 'activity.php', 'icon' => 'ph-bold ph-list-checks']
        ],
        'subsections' => [
            [
                'title' => 'เงื่อนไขการทำแบบประเมินกิจกรรม',
                'content' => 'เพื่อให้สอดคล้องตามเกณฑ์ประกันคุณภาพการศึกษา นักศึกษาที่เช็คชื่อเข้ากิจกรรมแล้วจะต้องทำแบบประเมินความพึงพอใจ:
• เมื่อเสร็จสิ้นกิจกรรม ผู้จัดจะเปิดระบบประเมินผล
• ไปที่เมนู <strong>"กิจกรรมของฉัน"</strong> หรือคลิกจากแจ้งเตือนกิจกรรมที่รอทำแบบประเมิน
• กดปุ่ม <strong>"ทำแบบประเมิน"</strong> ของกิจกรรมนั้นๆ เพื่อตอบแบบสอบถามระดับความพึงพอใจและข้อเสนอแนะเชิงสร้างสรรค์',
                'callout' => null
            ],
            [
                'title' => 'การอนุมัติหน่วยกิตและใบประกาศนียบัตรอัตโนมัติ',
                'content' => 'เมื่อกดยืนยันส่งแบบประเมินสำเร็จ:
• สถานะการเข้าร่วมจะเปลี่ยนเป็น <strong>"ผ่านกิจกรรมเรียบร้อย (Completed)"</strong> ทันที
• หน่วยกิตชั่วโมงกิจกรรมจะถูกสะสมเข้าสู่แฟ้มประวัติส่วนตัวโดยอัตโนมัติ
• หากกิจกรรมนั้นมีเกียรติบัตรดิจิทัล ระบบจะสร้างไฟล์ e-Certificate พร้อมรหัสตรวจสอบย้อนหลังให้ดาวน์โหลดได้ทันที',
                'callout' => [
                    'type' => 'success',
                    'title' => 'ระยะเวลาการเปิดทำแบบประเมิน',
                    'text' => 'แบบประเมินมักจะเปิดให้ตอบภายใน 3 - 7 วันหลังกิจกรรมสิ้นสุด กรุณาทำให้เสร็จสิ้นตามกรอบเวลาเพื่อไม่ให้เสียสิทธิ์การนับหน่วยกิต'
                ]
            ]
        ]
    ],
    [
        'id' => 'portfolio',
        'title' => 'แฟ้มสะสมผลงานและเกียรติบัตรดิจิทัล',
        'en_title' => 'Digital Portfolio & Certificates',
        'icon' => 'ph-fill ph-folder-notch-open',
        'badge' => 'e-Portfolio',
        'badge_color' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400',
        'summary' => 'ศูนย์รวมเกียรติบัตร ผลงานวิชาการ และทักษะวิชาชีพสำหรับใช้ยื่นฝึกงานและสมัครงาน',
        'quick_links' => [
            ['label' => 'จัดการแฟ้มผลงาน', 'url' => 'portfolio.php', 'icon' => 'ph-bold ph-identification-card']
        ],
        'subsections' => [
            [
                'title' => 'ระบบรวบรวมประวัติและเกียรติบัตรอัตโนมัติ',
                'content' => 'ทุกกิจกรรมที่นักศึกษาเข้าร่วมและผ่านการประเมินจะถูกรวบรวมไว้ใน Portfolio ของคุณโดยอัตโนมัติ:
• แสดงรายการกิจกรรม วันที่เข้าร่วม จำนวนชั่วโมง และประเภทกิจกรรมอย่างครบถ้วน
• มีปุ่มดาวน์โหลดไฟล์เกียรติบัตรดิจิทัล (PDF) คุณภาพสูง พร้อมลายน้ำและรหัส Verification ป้องกันการปลอมแปลง',
                'callout' => null
            ],
            [
                'title' => 'การเพิ่มผลงาน โครงงาน และทักษะ (Custom Projects & Skills)',
                'content' => 'เพื่อสร้างความโดดเด่นให้กับประวัติส่วนตัวในการสมัครฝึกงานหรือสัมภาษณ์งาน:
• สามารถเพิ่มโครงงานพัฒนาระบบ แอปพลิเคชัน หรือผลงานประกวดแข่งขัน
• แปะลิงก์ซอร์สโค้ดจาก <strong>GitHub / GitLab</strong>, ลิงก์ดีไซน์ <strong>Figma</strong> หรือ URL ของเว็บไซต์จริง
• เลือกแท็กทักษะเทคโนโลยี (Tech Stack) เช่น PHP, JavaScript, Python, Flutter, Docker, Figma ฯลฯ',
                'callout' => null
            ],
            [
                'title' => 'การส่งออกและแชร์พอร์ตโฟลิโอ (Export e-Portfolio)',
                'content' => 'คุณสามารถคลิกปุ่ม <strong>"ส่งออกพอร์ตโฟลิโอ"</strong> เพื่อสร้างเอกสารสรุปผลงานระดับทางการ หรือคัดลอกลิงก์โปรไฟล์สาธารณะเพื่อส่งให้ฝ่ายบุคคล (HR) หรืออาจารย์นิเทศก์ตรวจสอบได้ในคลิกเดียว',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'freshman-card',
        'title' => 'บัตรนักศึกษาดิจิทัลและคิวอาร์โค้ดประจำตัว',
        'en_title' => 'Digital Student ID & Personal QR',
        'icon' => 'ph-fill ph-identification-card',
        'badge' => 'Digital ID',
        'badge_color' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400',
        'summary' => 'บัตรประจำตัวนักศึกษาดิจิทัลบนสมาร์ตโฟน พร้อมคิวอาร์โค้ดระบุตัวตนสำหรับการลงทะเบียน',
        'quick_links' => [
            ['label' => 'ดูบัตรนักศึกษาดิจิทัล', 'url' => 'freshman_card.php', 'icon' => 'ph-bold ph-user-circle']
        ],
        'subsections' => [
            [
                'title' => 'คุณสมบัติของบัตรนักศึกษาดิจิทัล',
                'content' => 'บัตรนักศึกษาดิจิทัลช่วยให้คุณแสดงสถานะการเป็นนักศึกษาคณะเทคโนโลยีดิจิทัลได้ทุกที่:
• แสดงรูปถ่าย ชื่อ-นามสกุลภาษาไทยและภาษาอังกฤษ สาขาวิชา ชั้นปี และรหัสนักศึกษาอย่างคมชัด
• แสดงสถานะภาพนักศึกษาที่เป็นปัจจุบัน',
                'callout' => null
            ],
            [
                'title' => 'Personal Identification QR Code',
                'content' => 'บนบัตรนักศึกษาดิจิทัลจะมี <strong>Personal QR Code</strong> ประจำตัวของแต่ละคน:
• สามารถใช้ยื่นหน้าเครื่องสแกนของเจ้าหน้าที่ เพื่อให้เจ้าหน้าที่ใช้เครื่องยิงบาร์โค้ดสแกนเช็คชื่อเข้ากิจกรรมขนาดใหญ่ได้อย่างรวดเร็ว
• ป้องกันปัญหาการพิมพ์รหัสนักศึกษาผิดพลาดหรือสะกดชื่อผิด',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'eligibility',
        'title' => 'การตรวจสอบสิทธิ์ฝึกงานและสำเร็จการศึกษา',
        'en_title' => 'Internship & Graduation Eligibility',
        'icon' => 'ph-fill ph-check-square-offset',
        'badge' => 'Eligibility',
        'badge_color' => 'bg-teal-100 text-teal-700 dark:bg-teal-950/60 dark:text-teal-400',
        'summary' => 'ตรวจสอบความครบถ้วนของหน่วยกิตกิจกรรมตามเกณฑ์บังคับของคณะและมหาวิทยาลัย',
        'quick_links' => [
            ['label' => 'ตรวจสอบสิทธิ์ของฉัน', 'url' => 'eligibility.php', 'icon' => 'ph-bold ph-chart-donut']
        ],
        'subsections' => [
            [
                'title' => 'เกณฑ์ชั่วโมงกิจกรรมตามโครงสร้างหลักสูตร',
                'content' => 'นักศึกษาทุกคนจะต้องสะสมหน่วยกิตกิจกรรมให้ครบตามเกณฑ์ที่หลักสูตรกำหนด โดยแบ่งออกเป็นหมวดหมู่:
1. <strong>กิจกรรมบังคับมหาวิทยาลัย:</strong> กิจกรรมปฐมนิเทศ พิธีไหว้ครู และกิจกรรมคุณธรรมจริยธรรม
2. <strong>กิจกรรมบังคับคณะ / สาขาวิชา:</strong> กิจกรรมสัมมนาวิชาการ การอบรมทักษะเทคโนโลยีดิจิทัล และเตรียมความพร้อมสู่วิชาชีพ
3. <strong>กิจกรรมเลือกเสรี / บำเพ็ญประโยชน์:</strong> กิจกรรมจิตอาสา ชมรม และการแข่งขันภายนอก',
                'callout' => null
            ],
            [
                'title' => 'หลอดความคืบหน้า (Eligibility Progress Tracker)',
                'content' => 'ในหน้าระบบตรวจสอบสิทธิ์ จะมีแถบหลอดความคืบหน้า (Progress Bar) แจกแจงสถานะแต่ละหมวด:
• <strong>แถบสีส้ม/เหลือง:</strong> หน่วยกิตกิจกรรมยังไม่ครบตามเกณฑ์ขั้นต่ำ ต้องเข้าร่วมกิจกรรมเพิ่มเติม
• <strong>แถบสีเขียวเต็ม 100%:</strong> ผ่านเกณฑ์กิจกรรมครบถ้วน พร้อมสำหรับการยื่นคำร้องขอฝึกงานหรือขออนุมัติจบการศึกษา',
                'callout' => [
                    'type' => 'info',
                    'title' => 'การยื่นคำร้องขอฝึกงาน',
                    'text' => 'นักศึกษาจะต้องมีหน่วยกิตกิจกรรมครบถ้วนก่อนเปิดภาคเรียนที่ต้องออกฝึกงานอย่างน้อย 1 ภาคการศึกษา แนะนำให้หมั่นตรวจสอบสถานะอยู่เสมอ'
                ]
            ]
        ]
    ],
    [
        'id' => 'merchandise',
        'title' => 'การสั่งจองเสื้อคณะและสินค้าที่ระลึก',
        'en_title' => 'Merchandise & Shirt Pre-orders',
        'icon' => 'ph-fill ph-t-shirt',
        'badge' => 'Pre-order',
        'badge_color' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400',
        'summary' => 'ระบบสั่งจองเสื้อคณะดิจิทัล การชำระเงิน ตรวจสอบสลิป และรับเสื้อด้วย QR Code',
        'quick_links' => [
            ['label' => 'ไปยังหน้าระบบสั่งจองเสื้อ', 'url' => 'shirt_order.php', 'icon' => 'ph-bold ph-shopping-bag']
        ],
        'subsections' => [
            [
                'title' => 'ขั้นตอนการสั่งจองและการเลือกไซส์',
                'content' => 'เมื่อสโมสรนักศึกษาเปิดรอบการสั่งจองเสื้อคณะหรือเสื้อกิจกรรม:
1. ไปที่หน้าระบบสั่งจองเสื้อ เลือกรุ่นและสีเสื้อที่ต้องการ
2. ตรวจสอบ <strong>ตารางขนาดไซส์ (Size Chart)</strong> โดยละเอียด ทั้งขนาดรอบอกและความยาวเสื้อ
3. กรอกจำนวน และระบุชื่อ-รหัสนักศึกษาของผู้สั่งจอง',
                'callout' => [
                    'type' => 'warning',
                    'title' => 'ข้อพึงระวังเรื่องขนาดเสื้อ',
                    'text' => 'เมื่อคำสั่งซื้อได้รับการอนุมัติและส่งเข้าโรงงานผลิตแล้ว จะไม่สามารถขอเปลี่ยนไซส์หรือยกเลิกได้ กรุณาตรวจวัดขนาดตัวให้แน่ใจก่อนกดยืนยัน'
                ]
            ],
            [
                'title' => 'การชำระเงินและการรับเสื้อด้วย QR Code',
                'content' => '• สแกนจ่ายเงินผ่าน QR PromptPay ของสโมสรนักศึกษา และอัปโหลดภาพสลิปหลักฐานการโอน
• เมื่อเจ้าหน้าที่ตรวจสอบยอดเงินถูกต้อง สถานะจะเปลี่ยนเป็น <strong>"อนุมัติคำสั่งซื้อ"</strong>
• ระบบจะออก <strong>Pickup QR Code</strong> บนหน้าจอ ให้บันทึกภาพเก็บไว้
• ในวันนัดรับเสื้อ ให้นำ QR Code นี้ไปแสดงต่อเจ้าหน้าที่หน้าจุดแจกจ่ายเสื้อเพื่อรับเสื้อได้ทันที',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'alumni',
        'title' => 'เครือข่ายและทำเนียบศิษย์เก่า',
        'en_title' => 'DIGIT Alumni & Mentorship Network',
        'icon' => 'ph-fill ph-users-three',
        'badge' => 'Alumni & PDPA',
        'badge_color' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        'summary' => 'ศูนย์กลางเครือข่ายศิษย์เก่า แผนที่สถานที่ทำงาน ระบบพี่เลี้ยงแนะแนวอาชีพ และมาตรฐานคุ้มครองข้อมูล PDPA',
        'quick_links' => [
            ['label' => 'ไปยังหน้าทำเนียบศิษย์เก่า', 'url' => 'alumni.php', 'icon' => 'ph-bold ph-users-three']
        ],
        'subsections' => [
            [
                'title' => 'การค้นหาทำเนียบศิษย์เก่าและข้อมูลตลาดแรงงาน',
                'content' => 'ค้นหาและเชื่อมโยงเครือข่ายรุ่นพี่ที่สำเร็จการศึกษาไปแล้ว:
• <strong>ค้นหาแบบเรียลไทม์:</strong> พิมพ์ชื่อ ตำแหน่งงาน บริษัท หรือทักษะ Tech Stack
• <strong>ตัวกรองพหุมิติ:</strong> กรองตามสาขาวิชา รหัสรุ่น/ปีที่จบ และวิถีการทำงาน (On-site, Hybrid, Remote 100%)
• <strong>แผนที่และสถิติจังหวัด (Insights):</strong> สำรวจ 12 จังหวัดยอดนิยมที่ศิษย์เก่าเข้าทำงาน และคลิกเพื่อดูรายชื่อรุ่นพี่ในจังหวัดนั้นทันที',
                'callout' => null
            ],
            [
                'title' => 'ระบบขอคำปรึกษาพี่เลี้ยง (Alumni Mentorship Program)',
                'content' => 'นักศึกษาปัจจุบันสามารถขอคำแนะนำในการก้าวสู่อาชีพสายดิจิทัล:
• มองหาโปรไฟล์ศิษย์เก่าที่มีป้าย <strong>"พร้อมเป็นพี่เลี้ยง (Open for Mentorship)"</strong>
• กดปุ่ม <strong>"ขอคำปรึกษา / Mentorship"</strong> ระบุหัวข้อที่ต้องการขอคำแนะนำ เช่น การเตรียมพอร์ต, เทคนิคสัมภาษณ์งาน, หรือทักษะเฉพาะทาง
• กรอกข้อมูลติดต่อกลับเพื่อรอการประสานงานและการนัดหมายจากรุ่นพี่',
                'callout' => null
            ],
            [
                'title' => 'การขึ้นทะเบียนและมาตรฐานการคุ้มครองข้อมูลส่วนบุคคล (PDPA 100%)',
                'content' => 'ศิษย์เก่าสามารถขึ้นทะเบียนหรืออัปเดตข้อมูลตนเองผ่านแบบฟอร์ม 5 ขั้นตอน:
• ระบบปฏิบัติตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 (PDPA) อย่างเคร่งครัด
• มีการ Mask รหัสนักศึกษา (เช่น 601413***) ไม่มีการเปิดเผยเบอร์โทรศัพท์ส่วนตัว และไม่มีการบันทึกพิกัด GPS บ้านพักอาศัย
• ศิษย์เก่าสามารถใช้สิทธิขอแก้ไข ปิดการแสดงผล หรือลบข้อมูลได้ตลอดเวลา',
                'callout' => [
                    'type' => 'pdpa',
                    'title' => 'มาตรฐานการคุ้มครองข้อมูลส่วนบุคคล PDPA',
                    'text' => 'ระบบจัดเก็บข้อมูลบนฐานความยินยอม (Consent) และฐานประโยชน์อันชอบธรรม (Legitimate Interest) เพื่อการพัฒนาหลักสูตรและการสร้างเครือข่ายวิชาการเท่านั้น'
                ]
            ]
        ]
    ],
    [
        'id' => 'grievance',
        'title' => 'ระบบรับฟังเสียงนักศึกษาและการอุทธรณ์ทางวิชาการ',
        'en_title' => 'Student Voice & Academic Grievance',
        'icon' => 'ph-fill ph-scales',
        'badge' => 'SLA & PDPA',
        'badge_color' => 'bg-orange-100 text-[#f15927] dark:bg-orange-950/60 dark:text-orange-400',
        'summary' => 'ช่องทางยื่นเรื่องอุทธรณ์ผลการเรียน ข้อสอบ คุณภาพการสอน โหมดไม่เปิดเผยตัวตน การยื่นข้อโต้แย้ง และการติดตาม Ticket ตามกรอบเวลา SLA',
        'quick_links' => [
            ['label' => 'ส่งเรื่องร้องเรียน / ข้อเสนอแนะ', 'url' => 'grievance.php?tab=submit', 'icon' => 'ph-bold ph-note-pencil'],
            ['label' => 'ติดตามสถานะ Ticket', 'url' => 'grievance.php?tab=track', 'icon' => 'ph-bold ph-ticket'],
            ['label' => 'ดูแผนผังขั้นตอน & SLA', 'url' => 'grievance.php?tab=guide', 'icon' => 'ph-bold ph-flow-arrow']
        ],
        'subsections' => [
            [
                'title' => 'หมวดหมู่การรับเรื่อง 6 ด้านอย่างครอบคลุมและกรอบเวลา SLA',
                'content' => 'นักศึกษาสามารถสะท้อนเสียงและยื่นเรื่องร้องเรียนได้อย่างโปร่งใสใน 6 หมวดหลัก (เลือกดูผู้รับผิดชอบจากแผนผัง STEP 03 แล้วกด <strong>"ส่งเรื่องในหมวดนี้เลย"</strong> ได้ทันที):
1. <strong>เรื่องเกรด / การวัดผล (SLA 3–7 วันทำการ):</strong> ขอตรวจกระดาษคำตอบ, คะแนนเก็บไม่ครบ, ตัดเกรดคลาดเคลื่อน
2. <strong>หลักสูตร & การสอน (SLA 5–10 วันทำการ):</strong> การเข้าสอนของอาจารย์, การมอบหมายงาน, เนื้อหาไม่ตรง มคอ.
3. <strong>ฝึกงาน & สหกิจศึกษา (SLA 2–5 วันทำการ):</strong> ปัญหาในสถานประกอบการ, งานไม่ตรงสาย, เบี้ยเลี้ยง
4. <strong>ห้องแล็บ & ไอที (ด่วน SLA 1–3 วันทำการ):</strong> คอมพิวเตอร์ชำรุด, โปรแกรมใช้งานไม่ได้, Wi-Fi ดับ, แอร์เสีย
5. <strong>กิจการนักศึกษา (SLA 3–7 วันทำการ):</strong> ทุนการศึกษา, การบันทึกชั่วโมงกิจกรรม, สวัสดิภาพนักศึกษา
6. <strong>ข้อเสนอแนะทั่วไป (ด่วน SLA 1–3 วันทำการ):</strong> การพัฒนาสิ่งแวดล้อมและบริการทั่วไปของคณะ',
                'callout' => null
            ],
            [
                'title' => 'ขั้นตอนการส่งเรื่อง แนบหลักฐาน และโหมดไม่เปิดเผยตัวตน (PDPA)',
                'content' => '• เลือกเปิดเผยตัวตน (แนะนำกรณีอุทธรณ์คะแนนหรือให้ติดต่อกลับ) หรือเปิดสวิตช์ <strong>"ไม่ระบุตัวตน (ส่งแบบนิรนาม)"</strong> โดยระบบจะไม่บันทึกรหัสนักศึกษา ชื่อ อีเมล หรือ IP
• กรอกข้อมูลบริบท (วิชา/อาจารย์/สถานประกอบการ) หัวข้อ รายละเอียด และแนบหลักฐานประกอบได้ (JPG, PNG, WEBP, GIF, PDF, DOC, DOCX ขนาดไม่เกิน 10MB) จากนั้นกรอก CAPTCHA และติ๊กยินยอม PDPA
• หลังส่งสำเร็จระบบจะส่งแจ้งเตือนไปยังผู้รับผิดชอบผ่าน LINE ทันที พร้อมออกรหัสติดตาม Ticket
• <strong>นโยบายห้ามตอบโต้ (Non-Retaliation Policy):</strong> คณะมีระเบียบกำกับดูแลอย่างเคร่งครัด การร้องเรียนจะไม่ส่งผลกระทบต่อสถานะนักศึกษา การตัดเกรด หรือความสัมพันธ์กับคณาจารย์ทั้งสิ้น',
                'callout' => [
                    'type' => 'pdpa',
                    'title' => 'การยินยอมตามมาตรฐาน PDPA',
                    'text' => 'ระบบมีกล่องทำเครื่องหมายยืนยันความยินยอมรับทราบนโยบายความเป็นส่วนตัว (PDPA Consent) ก่อนส่งเรื่อง และมีปุ่มอ่านประกาศ PDPA ฉบับเต็ม รวมถึงปุ่ม "คู่มือการใช้งาน" ให้เปิดดูได้ทันทีจากหน้า grievance.php'
                ]
            ],
            [
                'title' => 'การติดตามสถานะ Ticket การยื่นข้อโต้แย้ง และการประเมินดาว',
                'content' => '• นำรหัสติดตาม เช่น <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 font-mono text-[#f15927]">VOC-2569-XXXXX</code> (แนะนำให้กดปุ่มคัดลอกหรือบันทึกภาพไว้ทันทีหลังส่ง) ไปกรอกในแท็บ <strong>"ติดตามสถานะเรื่อง"</strong> เพื่อดูไทม์ไลน์ 5 ขั้นตอน (ยื่นเรื่อง ➔ ส่งต่อตรวจสอบ ➔ ไต่สวนข้อเท็จจริง ➔ ชี้แจง/แก้ไขแล้ว ➔ ยุติเรื่อง)
• <strong>กรณียังไม่พึงพอใจคำชี้แจง:</strong> สามารถกดปุ่ม <strong>"ยื่นข้อโต้แย้งเพิ่มเติม"</strong> เพื่อแนบเหตุผลและหลักฐานเพิ่มเติมให้พิจารณาใหม่ได้ 1 ครั้ง
• <strong>เมื่อพอใจผลการพิจารณา:</strong> กดปุ่ม <strong>"ยืนยันการรับทราบข้อมูล"</strong> เพื่อปิดเรื่อง (Closed) และคลิกให้คะแนนดาว (1–5 ดาว) เพื่อสะท้อนความพึงพอใจและช่วยคณะปรับปรุงบริการให้ดียิ่งขึ้น',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'surveys',
        'title' => 'แบบสำรวจภาวะการมีงานทำและประเมินบัณฑิต',
        'en_title' => 'Employment & Employer Surveys',
        'icon' => 'ph-fill ph-chart-bar',
        'badge' => 'Survey',
        'badge_color' => 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400',
        'summary' => 'แบบสำรวจภาวะการมีงานทำของบัณฑิตจบใหม่ และแบบประเมินความพึงพอใจของผู้ใช้บัณฑิต',
        'quick_links' => [
            ['label' => 'ไปที่หน้าระบบสำรวจ', 'url' => 'alumni.php?mode=insights', 'icon' => 'ph-bold ph-chart-line-up']
        ],
        'subsections' => [
            [
                'title' => 'แบบสำรวจภาวะการมีงานทำของบัณฑิต (Graduate Employment Survey)',
                'content' => 'สำหรับนักศึกษาชั้นปีสุดท้ายและผู้สำเร็จการศึกษา:
• สำรวจข้อมูลการมีงานทำ ระยะเวลาหางาน องค์กรที่เข้าทำงาน และระดับเงินเดือนเริ่มต้น
• ข้อมูลจะถูกนำไปประมวลผลในระดับสถิติภาพรวม (Aggregated Data) ตามมาตรฐานกระทรวงการอุดมศึกษา วิทยาศาสตร์ วิจัยและนวัตกรรม (อว.) เพื่อใช้ในการพัฒนาปรับปรุงหลักสูตรการศึกษาให้ตรงกับความต้องการของตลาดงาน',
                'callout' => null
            ],
            [
                'title' => 'แบบประเมินความพึงพอใจของผู้ใช้บัณฑิต (Employer Satisfaction Survey)',
                'content' => 'สำหรับสถานประกอบการหรือหัวหน้างานที่มีบัณฑิต DIGIT ปฏิบัติงาน:
• ประเมินทักษะด้านเทคโนโลยี (Hard Skills), ทักษะการทำงานร่วมกับผู้อื่น (Soft Skills), และคุณธรรมจริยธรรมในวิชาชีพ
• ช่วยให้คณะได้รับเสียงสะท้อนจากภาคอุตสาหกรรมจริงเพื่อนำมาปรับเนื้อหาการเรียนการสอน',
                'callout' => null
            ]
        ]
    ],
    [
        'id' => 'support',
        'title' => 'ศูนย์ช่วยเหลือและแจ้งปัญหาการใช้งาน',
        'en_title' => 'Helpdesk & Technical Support',
        'icon' => 'ph-fill ph-lifebuoy',
        'badge' => 'Support',
        'badge_color' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        'summary' => 'ช่องทางการติดต่อผู้ดูแลระบบ ฝ่ายพัฒนานักศึกษา และข้อแนะนำเมื่อพบข้อขัดข้อง',
        'quick_links' => [
            ['label' => 'ติดต่อผู้ดูแลระบบ', 'url' => 'contact.php', 'icon' => 'ph-bold ph-envelope-simple']
        ],
        'subsections' => [
            [
                'title' => 'ช่องทางการติดต่อเจ้าหน้าที่คณะ',
                'content' => 'หากพบปัญหาในการใช้งานระบบหรือมีข้อสงสัย สามารถติดต่อได้ตามช่องทางดังนี้:
• <strong>สำนักงานคณบดี คณะเทคโนโลยีดิจิทัล:</strong> มหาวิทยาลัยราชภัฏเชียงราย 80 หมู่ 9 ต.บ้านดู่ อ.เมือง จ.เชียงราย 57100
• <strong>โทรศัพท์:</strong> 053-776000 ต่อ สำนักงานคณะเทคโนโลยีดิจิทัล (วันจันทร์ - ศุกร์ 08:30 - 16:30 น.)
• <strong>อีเมลประสานงาน:</strong> <a href="mailto:digit@crru.ac.th" class="text-[#f15927] underline font-medium">digit@crru.ac.th</a>
• <strong>ส่งข้อความผ่านระบบ:</strong> คลิกปุ่ม "ส่งข้อความหาผู้ดูแลระบบ" เพื่อแนบรูปภาพหน้าจอและข้อความแจ้งปัญหาโดยตรง',
                'callout' => null
            ],
            [
                'title' => 'คำถามที่พบบ่อย (FAQ)',
                'content' => '• <strong>สแกนเช็คชื่อแล้วระบบแจ้งว่าอยู่นอกพื้นที่:</strong> ตรวจสอบว่าเปิดโหมด GPS ความแม่นยำสูง และไม่ได้เชื่อมต่อ VPN
• <strong>ทำแบบประเมินแล้วหน่วยกิตไม่ขึ้น:</strong> รอระบบประมวลผลประมาณ 1 - 2 นาที หรือรีเฟรชหน้าประวัติกิจกรรม
• <strong>ต้องการเปลี่ยนรูปถ่ายบัตรนักศึกษาดิจิทัล:</strong> ไปที่หน้าโปรไฟล์ และกดอัปโหลดรูปภาพหน้าตรงที่สุภาพ',
                'callout' => null
            ]
        ]
    ]
];
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<!-- Custom Styles for Scroll Spy, Search Highlighting & Solid Clean Docs -->
<style>
    html {
        scroll-behavior: smooth;
        scroll-padding-top: 96px;
    }

    .doc-section {
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .nav-link.active {
        color: #f15927 !important;
        font-weight: 700 !important;
        border-left-color: #f15927 !important;
        background-color: #fff7ed;
    }

    .dark .nav-link.active {
        background-color: rgba(241, 89, 39, 0.12);
        color: #fb923c !important;
        border-left-color: #f15927 !important;
    }

    @media print {
        aside, nav, #header-action-bar, #manual-search-container, .print-hide {
            display: none !important;
        }
        main {
            width: 100% !important;
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
        }
    }
</style>

<div class="min-h-[calc(100vh-80px)] bg-[#f8f9fa] dark:bg-slate-900 pt-6 md:pt-10 pb-28 md:pb-16 font-sans">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- =================================================================== -->
        <!-- DOCUMENTATION HEADER & SYSTEM OVERVIEW WORKFLOW                     -->
        <!-- =================================================================== -->
        <header class="mb-8 pb-8 border-b border-slate-200 dark:border-slate-800">
            
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-4" aria-label="Breadcrumb">
                <a href="<?= app_url('') ?>" class="hover:text-[#f15927] transition-colors flex items-center gap-1">
                    <i class="ph-bold ph-house-line text-sm"></i>
                    <span>หน้าหลัก</span>
                </a>
                <i class="ph-bold ph-caret-right text-[10px] text-slate-400"></i>
                <span class="text-slate-800 dark:text-slate-200 font-bold">คู่มือการใช้งานระบบ (Documentation)</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 flex items-center justify-center text-xl shrink-0">
                            <i class="ph-fill ph-book-open-text"></i>
                        </span>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-slate-900 dark:text-white tracking-tight">
                            คู่มือการใช้งานระบบดิจิทัลนักศึกษา (DIGIT Docs)
                        </h1>
                    </div>
                    <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm lg:text-base max-w-3xl leading-relaxed font-normal">
                        เอกสารคู่มือการใช้งานระบบจัดการกิจกรรมนักศึกษาและบริการดิจิทัลของคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ครอบคลุมการเข้าสู่ระบบ กิจกรรม พอร์ตโฟลิโอ เครือข่ายศิษย์เก่า และการอุทธรณ์ทางวิชาการ
                    </p>
                </div>

                <!-- Right Side Metadata Badges & Print -->
                <div class="flex items-center gap-2 self-start lg:self-auto shrink-0 flex-wrap" id="header-action-bar">
                    <span class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5 shadow-xs">
                        <i class="ph-fill ph-stack text-orange-500"></i>
                        <span id="topicCountBadge"><?= count($manualTopics) ?> หมวดหมู่ระบบ</span>
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5 shadow-xs">
                        <i class="ph-fill ph-shield-check"></i>
                        <span>PDPA Compliant</span>
                    </span>
                    <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition-colors flex items-center gap-1.5">
                        <i class="ph-bold ph-printer"></i>
                        <span>พิมพ์เอกสาร</span>
                    </button>
                </div>
            </div>

            <!-- 🌟 CLEAN SOLID SYSTEM PIPELINE: Student Journey Workflow 🌟 -->
            <div class="mt-8 bg-white dark:bg-slate-800/80 rounded-2xl p-6 sm:p-8 border border-slate-200 dark:border-slate-700 shadow-xs">
                <div class="flex items-center justify-between flex-wrap gap-2 mb-6 pb-4 border-b border-slate-100 dark:border-slate-700/60">
                    <div>
                        <span class="text-[10px] font-mono font-bold tracking-wider uppercase text-[#f15927]">SYSTEM PIPELINE • END-TO-END WORKFLOW</span>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mt-0.5">
                            วงจรการดำเนินงานในระบบดิจิทัลนักศึกษา (Student Journey)
                        </h2>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400">กระบวนการ 5 ขั้นตอนอัตโนมัติ</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 relative">
                    
                    <!-- Step 1 -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-7 h-7 rounded-lg bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 font-bold text-xs flex items-center justify-center font-mono">01</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-orange-100 text-[#f15927] dark:bg-orange-950/60">SSO</span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">เข้าสู่ระบบ & ยืนยันตน</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">กรอกรหัสนักศึกษาหรืออีเมลมหาวิทยาลัยเพื่อเข้าสู่ระบบอย่างปลอดภัย</p>
                        </div>
                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-700 flex items-center gap-1">
                            <i class="ph-bold ph-sign-in text-[#f15927]"></i> เข้าใช้งานทันที
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 border border-blue-200/80 dark:border-blue-900/60 font-bold text-xs flex items-center justify-center font-mono">02</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 text-blue-700 dark:bg-blue-950/60">GPS/QR</span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">เช็คชื่อเข้าร่วมงาน</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">สแกน QR Code หน้างานพร้อมตรวจสอบพิกัดสถานที่จัดจริง</p>
                        </div>
                        <div class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-700 flex items-center gap-1">
                            <i class="ph-bold ph-camera"></i> ตรวจพิกัด & เวลา
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-7 h-7 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 border border-purple-200/80 dark:border-purple-900/60 font-bold text-xs flex items-center justify-center font-mono">03</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-950/60">Evaluation</span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">ทำแบบประเมิน</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">ตอบแบบสอบถามความพึงพอใจหลังเสร็จสิ้นกิจกรรม</p>
                        </div>
                        <div class="text-[11px] font-semibold text-purple-600 dark:text-purple-400 mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-700 flex items-center gap-1">
                            <i class="ph-bold ph-clipboard-text"></i> ส่งข้อเสนอแนะ
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 border border-emerald-200/80 dark:border-emerald-900/60 font-bold text-xs flex items-center justify-center font-mono">04</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60">e-Portfolio</span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">หน่วยกิต & Portfolio</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">สะสมชั่วโมงกิจกรรม เกียรติบัตร และทักษะวิชาชีพลงพอร์ต</p>
                        </div>
                        <div class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-700 flex items-center gap-1">
                            <i class="ph-bold ph-seal-check"></i> บันทึกหน่วยกิตทันที
                        </div>
                    </div>

                    <!-- Step 5 -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-600 border border-rose-200/80 dark:border-rose-900/60 font-bold text-xs flex items-center justify-center font-mono">05</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-950/60">Career/Voice</span>
                            </div>
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white">ศิษย์เก่า & อุทธรณ์</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">ต่อยอดเครือข่ายพี่เลี้ยง และมีช่องทางสะท้อนเสียงแบบนิรนาม</p>
                        </div>
                        <div class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-700 flex items-center gap-1">
                            <i class="ph-bold ph-scales"></i> คุ้มครองสิทธิ์ PDPA
                        </div>
                    </div>

                </div>
            </div>

            <!-- =============================================================== -->
            <!-- LIVE SEARCH & TOPIC FILTER (AUTOMATIC REALTIME SEARCH)          -->
            <!-- =============================================================== -->
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-3 bg-white dark:bg-slate-800 p-3 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xs" id="manual-search-container">
                <div class="relative flex-1 w-full">
                    <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                    <input type="text" id="manualSearchInput" oninput="handleManualSearch(this.value)"
                        placeholder="พิมพ์ค้นหาหัวข้อคู่มือ เช่น เกรด, เช็คชื่อ, QR, สิทธิ์ฝึกงาน, PDPA, Alumni, เสื้อคณะ... (กด / เพื่อค้นหา)"
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 text-slate-900 dark:text-white text-xs sm:text-sm focus:border-[#f15927] focus:ring-1 focus:ring-[#f15927] focus:outline-none transition-colors">
                    <button type="button" id="clearSearchBtn" onclick="clearManualSearch()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ph-bold ph-x-circle text-base"></i>
                    </button>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                    <span id="searchResultStats" class="text-xs font-mono font-semibold text-slate-500 dark:text-slate-400">
                        แสดงทั้งหมด <?= count($manualTopics) ?> หมวดหมู่
                    </span>
                </div>
            </div>

        </header>

        <!-- =================================================================== -->
        <!-- MAIN DOCUMENTATION LAYOUT (AUTO-SYNC SIDEBAR & CONTENT)             -->
        <!-- =================================================================== -->
        <div class="flex flex-col lg:flex-row gap-8 items-start">
            
            <!-- LEFT SIDEBAR: AUTOMATIC TABLE OF CONTENTS (TOC) -->
            <aside class="w-full lg:w-72 shrink-0 lg:sticky lg:top-[90px] z-20">
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-xs border border-slate-200 dark:border-slate-700">
                    
                    <div class="flex items-center justify-between pb-3.5 mb-3 border-b border-slate-100 dark:border-slate-700">
                        <h2 class="font-bold text-slate-900 dark:text-white text-xs uppercase tracking-wider flex items-center gap-2">
                            <i class="ph-bold ph-list-dashes text-[#f15927]"></i>
                            <span>สารบัญคู่มือ (TOC)</span>
                        </h2>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 font-bold text-slate-600 dark:text-slate-300">
                            <?= count($manualTopics) ?> หัวข้อ
                        </span>
                    </div>

                    <!-- Dynamic Navigation List -->
                    <nav class="flex flex-col gap-1 text-xs max-h-[calc(100vh-220px)] overflow-y-auto custom-scrollbar pr-1" id="toc-nav-list" aria-label="Manual Table of Contents">
                        <?php foreach ($manualTopics as $idx => $topic): 
                            $topicNum = $idx + 1;
                        ?>
                            <a href="#<?= htmlspecialchars($topic['id']) ?>" 
                               id="toc-link-<?= htmlspecialchars($topic['id']) ?>"
                               class="nav-link py-2 px-2.5 rounded-lg border-l-2 border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-all font-medium flex items-center justify-between group gap-2"
                               data-target="<?= htmlspecialchars($topic['id']) ?>"
                               title="<?= htmlspecialchars($topic['title']) ?>">
                                <div class="flex items-center gap-2 truncate">
                                    <i class="<?= htmlspecialchars($topic['icon']) ?> text-slate-400 group-hover:text-[#f15927] shrink-0 text-sm"></i>
                                    <span class="truncate"><?= $topicNum ?>. <?= htmlspecialchars($topic['title']) ?></span>
                                </div>
                                <?php if (!empty($topic['badge'])): ?>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded font-mono font-bold shrink-0 <?= $topic['badge_color'] ?? 'bg-slate-100 text-slate-600' ?>">
                                        <?= htmlspecialchars($topic['badge']) ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>

                    <!-- Quick Support Banner in Sidebar -->
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700 text-center">
                        <a href="<?= app_url('contact.php') ?>" class="w-full py-2 px-3 rounded-lg bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 shadow-xs">
                            <i class="ph-bold ph-headset text-sm text-[#f15927]"></i>
                            <span>แจ้งปัญหาการใช้งาน</span>
                        </a>
                    </div>

                </div>
            </aside>

            <!-- RIGHT MAIN CONTENT: AUTOMATICALLY RENDERED FROM REGISTRY -->
            <main class="flex-1 w-full bg-white dark:bg-slate-800 rounded-2xl p-6 sm:p-8 lg:p-10 shadow-xs border border-slate-200 dark:border-slate-700 space-y-12" id="manual-content-container">

                <!-- No Search Results Placeholder -->
                <div id="noSearchResultsBox" class="hidden py-12 text-center text-slate-500 dark:text-slate-400">
                    <i class="ph-bold ph-magnifying-glass text-4xl text-slate-300 dark:text-slate-600 mb-3 inline-block"></i>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white mb-1">ไม่พบหัวข้อที่ตรงกับคำค้นหา</h3>
                    <p class="text-xs">กรุณาลองใช้คำค้นหาอื่น เช่น เกรด, เช็คชื่อ, QR, สิทธิ์ฝึกงาน, PDPA หรือ Alumni</p>
                    <button type="button" onclick="clearManualSearch()" class="mt-4 px-4 py-2 rounded-lg bg-[#f15927] text-white text-xs font-bold hover:bg-[#d94a1d] transition-colors">
                        ล้างคำค้นหา
                    </button>
                </div>

                <?php foreach ($manualTopics as $idx => $topic): 
                    $topicNum = $idx + 1;
                ?>
                    <!-- ========================================================= -->
                    <!-- SECTION <?= $topicNum ?>: <?= strtoupper($topic['id']) ?> -->
                    <!-- ========================================================= -->
                    <section id="<?= htmlspecialchars($topic['id']) ?>" 
                             class="doc-section scroll-mt-24"
                             data-title="<?= htmlspecialchars($topic['title']) ?>"
                             data-num="<?= $topicNum ?>"
                             data-icon="<?= htmlspecialchars($topic['icon']) ?>">

                        <!-- Section Header -->
                        <div class="flex items-start justify-between gap-3 pb-3.5 mb-6 border-b border-slate-200 dark:border-slate-700">
                            <div class="flex items-start gap-3.5">
                                <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 flex items-center justify-center text-xl shrink-0 mt-0.5">
                                    <i class="<?= htmlspecialchars($topic['icon']) ?>"></i>
                                </span>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white">
                                            <?= $topicNum ?>. <?= htmlspecialchars($topic['title']) ?>
                                        </h2>
                                        <?php if (!empty($topic['badge'])): ?>
                                            <span class="text-[11px] px-2 py-0.5 rounded font-mono font-bold <?= $topic['badge_color'] ?? 'bg-slate-100 text-slate-600' ?>">
                                                <?= htmlspecialchars($topic['badge']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($topic['en_title'])): ?>
                                        <div class="text-[11px] font-mono text-slate-400 uppercase tracking-wider mt-0.5">
                                            <?= htmlspecialchars($topic['en_title']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($topic['summary'])): ?>
                                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            <?= htmlspecialchars($topic['summary']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Copy Link Action -->
                            <button type="button" onclick="copySectionAnchor('<?= htmlspecialchars($topic['id']) ?>')" 
                                    title="คัดลอกลิงก์หัวข้อนี้" 
                                    class="p-2 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors shrink-0 flex items-center gap-1 text-xs font-semibold">
                                <i class="ph-bold ph-link text-base"></i>
                                <span class="hidden sm:inline">คัดลอกลิงก์</span>
                            </button>
                        </div>

                        <!-- Subsections -->
                        <div class="space-y-6 text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed font-normal">
                            <?php foreach ($topic['subsections'] as $subIdx => $sub): 
                                $subNum = $topicNum . '.' . ($subIdx + 1);
                            ?>
                                <div class="subsection-item space-y-2">
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#f15927] inline-block"></span>
                                        <span><?= $subNum ?> <?= htmlspecialchars($sub['title']) ?></span>
                                    </h3>
                                    
                                    <div class="pl-3.5 space-y-2">
                                        <div class="leading-relaxed">
                                            <?= nl2br($sub['content']) ?>
                                        </div>

                                        <!-- Callout Box if present -->
                                        <?php if (!empty($sub['callout'])): 
                                            $callout = $sub['callout'];
                                            $cType = $callout['type'] ?? 'info';
                                            $boxClasses = 'bg-blue-50 dark:bg-blue-950/30 border-blue-200 dark:border-blue-900/60 text-blue-900 dark:text-blue-200';
                                            $iconClass = 'ph-fill ph-info text-blue-600 dark:text-blue-400';
                                            
                                            if ($cType === 'warning') {
                                                $boxClasses = 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-900/60 text-amber-900 dark:text-amber-200';
                                                $iconClass = 'ph-fill ph-warning text-amber-600 dark:text-amber-400';
                                            } elseif ($cType === 'success') {
                                                $boxClasses = 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-900/60 text-emerald-900 dark:text-emerald-200';
                                                $iconClass = 'ph-fill ph-check-circle text-emerald-600 dark:text-emerald-400';
                                            } elseif ($cType === 'pdpa') {
                                                $boxClasses = 'bg-emerald-50/80 dark:bg-emerald-950/40 border-emerald-300 dark:border-emerald-800 text-emerald-950 dark:text-emerald-200';
                                                $iconClass = 'ph-fill ph-shield-check text-emerald-600 dark:text-emerald-400';
                                            }
                                        ?>
                                            <div class="p-3.5 rounded-xl border <?= $boxClasses ?> text-xs leading-relaxed flex items-start gap-2.5 mt-2">
                                                <i class="<?= $iconClass ?> text-lg shrink-0 mt-0.5"></i>
                                                <div>
                                                    <?php if (!empty($callout['title'])): ?>
                                                        <strong class="block font-bold mb-0.5"><?= htmlspecialchars($callout['title']) ?></strong>
                                                    <?php endif; ?>
                                                    <span><?= htmlspecialchars($callout['text']) ?></span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Quick Navigation / Feature Links -->
                        <?php if (!empty($topic['quick_links'])): ?>
                            <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700/60 flex items-center gap-3 flex-wrap">
                                <?php foreach ($topic['quick_links'] as $qlink): ?>
                                    <a href="<?= app_url($qlink['url']) ?>" 
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-[#f15927] text-slate-700 hover:text-white dark:bg-slate-700 dark:text-slate-200 dark:hover:bg-[#f15927] dark:hover:text-white text-xs font-bold transition-all shadow-xs">
                                        <i class="<?= htmlspecialchars($qlink['icon'] ?? 'ph-bold ph-arrow-square-out') ?>"></i>
                                        <span><?= htmlspecialchars($qlink['label']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                    </section>
                <?php endforeach; ?>

                <!-- Bottom Support Guarantee Card -->
                <div class="mt-12 p-6 sm:p-8 bg-slate-50 dark:bg-slate-800/60 rounded-2xl border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-4 text-left">
                        <div class="w-12 h-12 rounded-xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 flex items-center justify-center text-2xl shrink-0">
                            <i class="ph-fill ph-chat-teardrop-dots"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">ต้องการความช่วยเหลือเพิ่มเติม หรือพบข้อขัดข้อง?</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">ทีมพัฒนาระบบและฝ่ายพัฒนานักศึกษา คณะเทคโนโลยีดิจิทัล พร้อมประสานงานช่วยเหลือคุณ</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="<?= app_url('contact.php') ?>" class="px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-sm transition-colors flex items-center gap-1.5">
                            <i class="ph-bold ph-envelope-simple text-base"></i>
                            <span>ส่งข้อความหาผู้ดูแลระบบ</span>
                        </a>
                    </div>
                </div>

            </main>
        </div>

    </div>
</div>

<!-- ======================================================================= -->
<!-- JAVASCRIPT: AUTOMATIC TOC DISCOVERY, SCROLLSPY & REALTIME SEARCH        -->
<!-- ======================================================================= -->
<script>
/**
 * 1. Automatic Dynamic TOC Sync (Client-Side Auto Discovery)
 * ตรวจสอบความสอดคล้องระหว่างเนื้อหา .doc-section กับ Table of Contents
 * หากมีการแทรก Section เพิ่มเติมใน DOM ระบบจะสร้างลิงก์เข้าสู่ TOC ให้อัตโนมัติทันที
 */
function syncManualTOC() {
    const tocList = document.getElementById('toc-nav-list');
    if (!tocList) return;

    const sections = document.querySelectorAll('.doc-section');
    sections.forEach((sec, idx) => {
        const secId = sec.getAttribute('id');
        if (!secId) return;

        let existingLink = document.getElementById('toc-link-' + secId);
        if (!existingLink) {
            const title = sec.getAttribute('data-title') || sec.querySelector('h2')?.textContent || ('หัวข้อ ' + (idx + 1));
            const icon = sec.getAttribute('data-icon') || 'ph-fill ph-file-text';
            const num = sec.getAttribute('data-num') || (idx + 1);

            const newLink = document.createElement('a');
            newLink.id = 'toc-link-' + secId;
            newLink.href = '#' + secId;
            newLink.className = 'nav-link py-2 px-2.5 rounded-lg border-l-2 border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-all font-medium flex items-center justify-between group gap-2';
            newLink.setAttribute('data-target', secId);
            newLink.innerHTML = `
                <div class="flex items-center gap-2 truncate">
                    <i class="${icon} text-slate-400 group-hover:text-[#f15927] shrink-0 text-sm"></i>
                    <span class="truncate">${num}. ${title}</span>
                </div>
            `;
            tocList.appendChild(newLink);
        }
    });

    const totalCount = document.querySelectorAll('.doc-section').length;
    const badge = document.getElementById('topicCountBadge');
    if (badge) badge.textContent = `${totalCount} หมวดหมู่ระบบ`;
}

/**
 * 2. Real-time Live Search & Filter
 * ค้นหาข้อความในหัวข้อ สรุปเนื้อหา และข้อความย่อยทั้งหมดแบบ Real-time
 */
function handleManualSearch(query) {
    const q = query.trim().toLowerCase();
    const clearBtn = document.getElementById('clearSearchBtn');
    const sections = document.querySelectorAll('.doc-section');
    const noResultsBox = document.getElementById('noSearchResultsBox');
    const statsBadge = document.getElementById('searchResultStats');

    if (clearBtn) {
        if (q.length > 0) clearBtn.classList.remove('hidden');
        else clearBtn.classList.add('hidden');
    }

    let matchCount = 0;
    const totalCount = sections.length;

    sections.forEach(sec => {
        const secId = sec.getAttribute('id');
        const tocLink = document.getElementById('toc-link-' + secId);
        const textContent = sec.textContent.toLowerCase();

        if (q === '' || textContent.includes(q)) {
            sec.classList.remove('hidden');
            if (tocLink) tocLink.classList.remove('hidden');
            matchCount++;
        } else {
            sec.classList.add('hidden');
            if (tocLink) tocLink.classList.add('hidden');
        }
    });

    if (statsBadge) {
        if (q === '') {
            statsBadge.textContent = `แสดงทั้งหมด ${totalCount} หมวดหมู่`;
        } else {
            statsBadge.textContent = `พบ ${matchCount} จาก ${totalCount} หมวดหมู่`;
        }
    }

    if (noResultsBox) {
        if (matchCount === 0 && q.length > 0) {
            noResultsBox.classList.remove('hidden');
        } else {
            noResultsBox.classList.add('hidden');
        }
    }
}

function clearManualSearch() {
    const input = document.getElementById('manualSearchInput');
    if (input) {
        input.value = '';
        handleManualSearch('');
        input.focus();
    }
}

/**
 * 3. Copy Anchor Link to Clipboard
 */
function copySectionAnchor(sectionId) {
    const url = window.location.origin + window.location.pathname + '#' + sectionId;
    navigator.clipboard.writeText(url).then(() => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'คัดลอกลิงก์หัวข้อแล้ว!',
                text: '#' + sectionId,
                showConfirmButton: false,
                timer: 2000
            });
        }
    }).catch(err => {
        console.error('Copy failed', err);
    });
}

/**
 * 4. High-Performance ScrollSpy with IntersectionObserver
 */
function initScrollSpy() {
    const sections = document.querySelectorAll('.doc-section');
    const navLinks = document.querySelectorAll('.nav-link');

    window.addEventListener('scroll', () => {
        let current = '';
        const scrollPosition = window.scrollY + 120;

        sections.forEach(section => {
            if (section.classList.contains('hidden')) return;
            const sectionTop = section.offsetTop;
            const sectionHeight = section.clientHeight;
            if (scrollPosition >= sectionTop && scrollPosition < (sectionTop + sectionHeight)) {
                current = section.getAttribute('id');
            }
        });

        if (!current && sections.length > 0 && !sections[0].classList.contains('hidden')) {
            current = sections[0].getAttribute('id');
        }

        navLinks.forEach(link => {
            const target = link.getAttribute('data-target');
            if (target === current) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }, { passive: true });
}

// Global Keyboard Shortcut: Press '/' or 'Ctrl+K' to quickly search documentation
document.addEventListener('keydown', (e) => {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
        e.preventDefault();
        const searchInput = document.getElementById('manualSearchInput');
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    }
});

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    syncManualTOC();
    initScrollSpy();
});
</script>

<?php include 'includes/footer.php'; ?>