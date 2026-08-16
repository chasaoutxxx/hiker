import 'anggota_model.dart';
class BookingModel {
  DateTime? tanggalNaik;
  String? jalurMasuk;
  List<AnggotaModel> anggota = [];
  bool setujuAturan = false;
  bool setujuSanksi = false;
  bool get isWeekend => tanggalNaik?.weekday == DateTime.saturday || tanggalNaik?.weekday == DateTime.sunday;
  int hargaPerOrang(AnggotaModel a) {
    if (a.tipe == 'WNA') return 435000;
    if (a.tipe == 'Pelajar') return isWeekend ? 62000 : 52000;
    return isWeekend ? 92000 : 72000;
  }
  int get totalHarga => anggota.fold(0, (s, a) => s + hargaPerOrang(a));
}