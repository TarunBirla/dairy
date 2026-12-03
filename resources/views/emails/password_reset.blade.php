<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - SmartDairyWala</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 10px 25px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #001f52 0%, #002e79 100%); padding:28px 32px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:22px; font-weight:800; letter-spacing:0.3px;">
                                SmartDairyWala
                            </h1>
                            <p style="margin:6px 0 0; color:#bfdbfe; font-size:12px;">
                                Enterprise Dairy Management Platform
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <h2 style="margin:0 0 12px; font-size:18px; color:#0f172a;">
                                Password Reset Request / पासवर्ड रीसेट अनुरोध
                            </h2>
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#475569;">
                                नमस्ते <strong>{{ $user->name }}</strong>,
                            </p>
                            <p style="margin:0 0 22px; font-size:14px; line-height:1.6; color:#475569;">
                                हमें आपके SmartDairyWala खाते (<strong>{{ $user->email }}</strong>) का पासवर्ड रीसेट करने का अनुरोध प्राप्त हुआ है। नया पासवर्ड सेट करने के लिए नीचे दिए गए बटन पर क्लिक करें:
                            </p>

                            <div style="text-align:center; margin:28px 0;">
                                <a href="{{ $resetUrl }}"
                                   style="display:inline-block; background-color:#002e79; color:#ffffff; text-decoration:none; font-weight:700; font-size:14px; padding:13px 28px; border-radius:10px;">
                                    Reset Password / नया पासवर्ड बनाएं
                                </a>
                            </div>

                            <p style="margin:0 0 12px; font-size:12px; line-height:1.6; color:#64748b;">
                                यह पासवर्ड रीसेट लिंक <strong>60 मिनट</strong> तक मान्य है। यदि आपने यह अनुरोध नहीं किया है, तो कृपया इस ईमेल को अनदेखा करें।
                            </p>

                            <div style="margin-top:20px; padding-top:16px; border-top:1px solid #e2e8f0; font-size:11px; color:#94a3b8; word-break:break-all;">
                                यदि बटन काम न करे, तो नीचे दिए गए लिंक को कॉपी करके ब्राउज़र में खोलें:<br>
                                <a href="{{ $resetUrl }}" style="color:#002e79;">{{ $resetUrl }}</a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; padding:18px 32px; text-align:center; border-top:1px solid #e2e8f0; font-size:11px; color:#94a3b8;">
                            &copy; {{ date('Y') }} SmartDairyWala. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
