# Keep rules for R8 (minify/shrink) — plugin reflection & serialization.

# ---------- Umum ----------
-keepattributes Signature
-keepattributes *Annotation*
-keepattributes EnclosingMethod
-dontwarn sun.misc.**

# ---------- Pusher Channels (memakai Gson reflection di sisi Java) ----------
-keep class com.pusher.** { *; }
-dontwarn com.pusher.**

# ---------- Firebase (messaging/core) ----------
-keep class com.google.firebase.** { *; }
-dontwarn com.google.firebase.**
-dontwarn com.google.android.gms.**

# ---------- sqflite ----------
-keep class com.tekartik.sqflite.** { *; }
-dontwarn com.tekartik.sqflite.**

# ---------- OkHttp (dipakai beberapa plugin) ----------
-dontwarn okhttp3.**
-dontwarn okio.**

# ---------- Lainnya ----------
-dontwarn org.slf4j.impl.StaticLoggerBinder
