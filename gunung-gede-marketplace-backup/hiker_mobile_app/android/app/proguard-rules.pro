-dontwarn org.slf4j.impl.StaticLoggerBinder
-keep class org.slf4j.impl.StaticLoggerBinder { *; }

# Flutter Wrapper & Native Plugins
-keep class io.flutter.app.** { *; }
-keep class io.flutter.plugin.** { *; }
-keep class io.flutter.util.** { *; }
-keep class io.flutter.view.** { *; }
-keep class io.flutter.embedding.** { *; }
-ignorewarnings

# Firebase Messaging & Local Notifications
-keep class com.google.firebase.** { *; }
-keep class com.dexterous.flutterlocalnotifications.** { *; }

# SQLite / Sqflite Native Driver
-keep class com.tekartik.sqflite.** { *; }

# Background Service & Geolocator
-keep class id.flutter.plugins.backgroundservice.** { *; }
-keep class com.baseflow.geolocator.** { *; }

# Secure Storage & Gson/JSON
-keep class com.it_ne.flutter_secure_storage.** { *; }
-keep class com.google.gson.** { *; }
