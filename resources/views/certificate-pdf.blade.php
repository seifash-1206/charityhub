<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        .certificate {
            width: 8.5in;
            height: 11in;
            margin: 20px auto;
            background: #fff;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 40px;
            position: relative;
            border: 3px solid #2c3e50;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            font-size: 24px;
            color: #27ae60;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .title {
            font-size: 36px;
            color: #2c3e50;
            font-weight: bold;
            margin: 20px 0;
        }

        .subtitle {
            font-size: 16px;
            color: #7f8c8d;
            margin-bottom: 30px;
        }

        .content {
            text-align: center;
            margin: 40px 0;
        }

        .award-text {
            font-size: 18px;
            color: #34495e;
            margin: 20px 0;
            line-height: 1.8;
        }

        .donor-name {
            font-size: 28px;
            color: #27ae60;
            font-weight: bold;
            font-style: italic;
            margin: 20px 0;
        }

        .details {
            margin: 30px 0;
            font-size: 14px;
            color: #555;
            line-height: 1.8;
        }

        .detail-row {
            margin: 10px 0;
        }

        .detail-label {
            font-weight: bold;
            color: #2c3e50;
        }

        .qr-section {
            text-align: center;
            margin: 30px 0;
        }

        .qr-section img {
            width: 120px;
            height: 120px;
        }

        .signature-section {
            display: flex;
            justify-content: space-around;
            margin-top: 40px;
        }

        .signature {
            text-align: center;
            width: 30%;
        }

        .signature-line {
            border-top: 2px solid #2c3e50;
            margin-top: 50px;
            padding-top: 5px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 12px;
            color: #95a5a6;
        }

        .date-line {
            margin-top: 10px;
            color: #34495e;
        }
    </style>
</head>

<body>
    <div class="certificate">
        <div class="header">
            <div class="logo">🎗️ CharityHub</div>
            <div class="title">Certificate of Appreciation</div>
            <div class="subtitle">In Recognition of Generous Support</div>
        </div>

        <div class="content">
            <p class="award-text">This certificate is proudly presented to</p>
            <div class="donor-name">{{ $donor_name }}</div>
            <p class="award-text">For a generous donation of</p>
            <div style="font-size: 24px; color: #27ae60; font-weight: bold; margin: 15px 0;">{{ $amount }} {{ $currency }}</div>
            <p class="award-text">to support the important work of</p>
            <div style="font-size: 20px; color: #2c3e50; font-weight: bold; margin: 15px 0;">{{ $campaign_name }}</div>

            <div class="details">
                <div class="detail-row">
                    <span class="detail-label">Date of Contribution:</span> {{ $donation_date }}
                </div>
                <div class="detail-row">
                    <span class="detail-label">Campaign ID:</span> #{{ $campaign_id }}
                </div>
                <div class="detail-row">
                    <span class="detail-label">Certificate ID:</span> {{ $certificate_id }}
                </div>
            </div>

            <p class="award-text" style="margin-top: 20px;">Your commitment to making a difference is invaluable. Thank you for your support!</p>

            <div class="qr-section">
                <p style="font-size: 12px; color: #7f8c8d; margin-bottom: 10px;">Verify this certificate:</p>
                <img src="data:image/png;base64,{{ $qr_code }}" alt="QR Code">
            </div>
        </div>

        <div class="signature-section">
            <div class="signature">
                <div class="signature-line">CharityHub Director</div>
                <div class="date-line">{{ $issue_date }}</div>
            </div>
            <div class="signature">
                <div class="signature-line">Campaign Manager</div>
            </div>
        </div>

        <div class="footer">
            <p>CharityHub – Making a Difference Together</p>
            <p>www.charityhub.org | Certificate #{{ $certificate_id }}</p>
        </div>
    </div>
</body>

</html>