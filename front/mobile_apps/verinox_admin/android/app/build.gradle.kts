plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// A release keystore is supplied by the build environment, never by source control.
val releaseKeystorePath = System.getenv("VERINOX_ANDROID_KEYSTORE_PATH")
val releaseStorePassword = System.getenv("VERINOX_ANDROID_KEYSTORE_PASSWORD")
val releaseKeyAlias = System.getenv("VERINOX_ANDROID_KEY_ALIAS")
val releaseKeyPassword = System.getenv("VERINOX_ANDROID_KEY_PASSWORD")
val releaseKeystoreFile = releaseKeystorePath?.let { file(it) }
val releaseSigningConfigured = !releaseStorePassword.isNullOrBlank()
    && !releaseKeyAlias.isNullOrBlank()
    && !releaseKeyPassword.isNullOrBlank()
    && releaseKeystoreFile?.isFile == true

val verifyReleaseSigning = tasks.register("verifyReleaseSigning") {
    doLast {
        if (!releaseSigningConfigured) {
            throw GradleException(
                "Release signing requires VERINOX_ANDROID_KEYSTORE_PATH, " +
                    "VERINOX_ANDROID_KEYSTORE_PASSWORD, VERINOX_ANDROID_KEY_ALIAS, " +
                    "and VERINOX_ANDROID_KEY_PASSWORD; debug-key signing is disabled."
            )
        }
    }
}

tasks.configureEach {
    if (name == "assembleRelease" || name == "bundleRelease") {
        dependsOn(verifyReleaseSigning)
    }
}

android {
    namespace = "com.verinox.verinox_admin"
    compileSdk = 37
    ndkVersion = flutter.ndkVersion

    signingConfigs {
        if (releaseSigningConfigured) {
            create("release") {
                storeFile = requireNotNull(releaseKeystoreFile)
                storePassword = requireNotNull(releaseStorePassword)
                keyAlias = requireNotNull(releaseKeyAlias)
                keyPassword = requireNotNull(releaseKeyPassword)
            }
        }
    }

    compileOptions {
        isCoreLibraryDesugaringEnabled = true
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        // TODO: Specify your own unique Application ID (https://developer.android.com/studio/build/application-id.html).
        applicationId = "com.verinox.verinox_admin"
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        minSdk = 26
        targetSdk = flutter.targetSdkVersion
        // Uses the version code from pubspec.yaml. When using split APKs, 1000 * ABI_VERSION
        // is added automatically by Flutter. (https://developer.android.com/studio/build/configure-apk-splits#configure-APK-versions)
        // You can force using the value of versionCode by specifying the `-P force-version-code-ignoring-abi=true`
        // flag during build.
        versionCode = flutter.versionCode
        versionName = flutter.versionName
        manifestPlaceholders["msalSignatureHash"] =
            System.getenv("VERINOX_MSAL_SIGNATURE_HASH") ?: ""
    }

    buildTypes {
        release {
            if (releaseSigningConfigured) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

dependencies {
    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.5")
}
