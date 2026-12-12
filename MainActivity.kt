package com.deobhog.otpgateway

import android.Manifest
import android.app.Activity
import android.content.pm.PackageManager
import android.os.Bundle
import android.telephony.SmsManager
import android.view.Gravity
import android.widget.*

class MainActivity : Activity() {
    private lateinit var phone: EditText
    private lateinit var otp: EditText
    private lateinit var status: TextView
    private val requestCode = 101

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        val pad = 24
        val layout = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(pad, pad, pad, pad)
            gravity = Gravity.CENTER_HORIZONTAL
        }
        val title = TextView(this).apply {
            text = "DEOBHOG OTP GATEWAY"
            textSize = 23f
            setPadding(0, 12, 0, 24)
        }
        phone = EditText(this).apply {
            hint = "Mobile number with country code (e.g. 91XXXXXXXXXX)"
            inputType = 3
        }
        otp = EditText(this).apply {
            hint = "OTP (6 digits)"
            inputType = 2
        }
        val send = Button(this).apply {
            text = "Send OTP by SIM"
            setOnClickListener { sendOtp() }
        }
        status = TextView(this).apply {
            text = "Daily app limit: 100 messages. SMS sends only after your tap."
            textSize = 15f
            setPadding(0, 20, 0, 0)
        }
        layout.addView(title)
        layout.addView(phone)
        layout.addView(otp)
        layout.addView(send)
        layout.addView(status)
        setContentView(layout)
    }

    private fun sendOtp() {
        val number = phone.text.toString().trim()
        val code = otp.text.toString().trim()
        if (!number.matches(Regex("^91[6-9][0-9]{9}$"))) {
            status.text = "Valid Indian mobile number with 91 is required."
            return
        }
        if (!code.matches(Regex("^[0-9]{6}$"))) {
            status.text = "Enter a 6-digit OTP."
            return
        }
        if (checkSelfPermission(Manifest.permission.SEND_SMS) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(arrayOf(Manifest.permission.SEND_SMS), requestCode)
            return
        }
        try {
            val prefs = getSharedPreferences("usage", MODE_PRIVATE)
            val day = java.text.SimpleDateFormat("yyyyMMdd", java.util.Locale.US).format(java.util.Date())
            val savedDay = prefs.getString("day", "")
            val count = if (savedDay == day) prefs.getInt("count", 0) else 0
            if (count >= 100) {
                status.text = "Daily limit of 100 reached."
                return
            }
            val message = "Your verification code is $code. Do not share it with anyone."
            @Suppress("DEPRECATION")
            SmsManager.getDefault().sendTextMessage(number, null, message, null, null)
            prefs.edit().putString("day", day).putInt("count", count + 1).apply()
            status.text = "SMS send request submitted. Operator delivery is not guaranteed. Used: ${count + 1}/100"
        } catch (e: Exception) {
            status.text = "Could not send SMS: ${e.message}"
        }
    }

    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<out String>, grantResults: IntArray) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == this.requestCode && grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
            status.text = "Permission granted. Tap Send OTP by SIM again."
        } else if (requestCode == this.requestCode) {
            status.text = "SMS permission denied."
        }
    }
}
