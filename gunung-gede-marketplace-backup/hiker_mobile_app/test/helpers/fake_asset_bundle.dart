import 'dart:convert';

import 'package:flutter/services.dart';

/// Asset bundle palsu untuk widget test: menyediakan byte PNG valid untuk
/// gambar bitmap dan SVG minimal untuk file .svg, sehingga widget yang
/// memakai Image.asset / SvgPicture.asset tidak gagal di lingkungan test
/// (aset asli tidak dimuat oleh flutter test).
///
/// `AssetManifest.bin` dikembalikan sebagai manifest kosong yang valid
/// (map kosong ber-encode StandardMessageCodec) — kalau tidak, `Image.asset`
/// gagal dengan "Message corrupted".
class FakeAssetBundle extends CachingAssetBundle {
  static final ByteData _emptyManifest = ByteData.sublistView(
    const StandardMessageCodec().encodeMessage(<String, Object?>{})!,
  );

  static final Uint8List _transparentPng = base64Decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
  );

  static final Uint8List _minimalSvg = utf8.encode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>',
  );

  @override
  Future<ByteData> load(String key) async {
    if (key == 'AssetManifest.bin') {
      return _emptyManifest;
    }
    final bytes = key.endsWith('.svg') ? _minimalSvg : _transparentPng;
    return ByteData.sublistView(bytes);
  }
}
