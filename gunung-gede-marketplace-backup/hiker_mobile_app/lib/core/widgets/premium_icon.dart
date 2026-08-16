import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

enum PremiumIconName {
  bottomNavDashboard,
  bottomNavBooking,
  bottomNavTicket,
  bottomNavProfile,
  navigationArrowBack,
  navigationChevronRight,
  navigationClose,
  appbarNotification,
  appbarSearch,
  statusCheck,
  statusCancel,
  statusError,
  statusInfo,
  statusStar,
  natureMountain,
  natureTerrain,
  natureSun,
  natureCabin,
  actionCalendar,
  actionClock,
  actionCopy,
  actionDownload,
  peoplePeople,
  peoplePerson,
  peopleFavoriteOutline,
  hikingMapPin,
  hikingCompass,
  hikingHeart,
  hikingBoot,
  hikingTent,
  hikingBackpack,
  hikingWater,
  hikingTicketFill,
  hikingWallet,
  hikingStarFill,
  hikingMountains,
  hikingRoute,
  hikingGps,
  hikingWeather,
  hikingGuide,
  hikingPorter,
  hikingQrTicket,
  hikingReceipt,
  hikingWhatsapp,
  hikingSignOut,
  hikingExplore,
  hikingFilter,
  hikingShare,
}

extension PremiumIconPath on PremiumIconName {
  String get assetPath => 'assets/icons/premium/$_filename';

  String get _filename {
    switch (this) {
      case PremiumIconName.bottomNavDashboard:
        return 'bottom_nav_dashboard.svg';
      case PremiumIconName.bottomNavBooking:
        return 'bottom_nav_booking.svg';
      case PremiumIconName.bottomNavTicket:
        return 'bottom_nav_ticket.svg';
      case PremiumIconName.bottomNavProfile:
        return 'bottom_nav_profile.svg';
      case PremiumIconName.navigationArrowBack:
        return 'navigation_arrow_back.svg';
      case PremiumIconName.navigationChevronRight:
        return 'navigation_chevron_right.svg';
      case PremiumIconName.navigationClose:
        return 'navigation_close.svg';
      case PremiumIconName.appbarNotification:
        return 'appbar_notification.svg';
      case PremiumIconName.appbarSearch:
        return 'appbar_search.svg';
      case PremiumIconName.statusCheck:
        return 'status_check.svg';
      case PremiumIconName.statusCancel:
        return 'status_cancel.svg';
      case PremiumIconName.statusError:
        return 'status_error.svg';
      case PremiumIconName.statusInfo:
        return 'status_info.svg';
      case PremiumIconName.statusStar:
        return 'status_star.svg';
      case PremiumIconName.natureMountain:
        return 'nature_mountain.svg';
      case PremiumIconName.natureTerrain:
        return 'nature_terrain.svg';
      case PremiumIconName.natureSun:
        return 'nature_sun.svg';
      case PremiumIconName.natureCabin:
        return 'nature_cabin.svg';
      case PremiumIconName.actionCalendar:
        return 'action_calendar.svg';
      case PremiumIconName.actionClock:
        return 'action_clock.svg';
      case PremiumIconName.actionCopy:
        return 'action_copy.svg';
      case PremiumIconName.actionDownload:
        return 'action_download.svg';
      case PremiumIconName.peoplePeople:
        return 'people_people.svg';
      case PremiumIconName.peoplePerson:
        return 'people_person.svg';
      case PremiumIconName.peopleFavoriteOutline:
        return 'people_favorite_outline.svg';
      case PremiumIconName.hikingMapPin:
        return 'hiking_map_pin.svg';
      case PremiumIconName.hikingCompass:
        return 'hiking_compass.svg';
      case PremiumIconName.hikingHeart:
        return 'hiking_heart.svg';
      case PremiumIconName.hikingBoot:
        return 'hiking_boot.svg';
      case PremiumIconName.hikingTent:
        return 'hiking_tent.svg';
      case PremiumIconName.hikingBackpack:
        return 'hiking_backpack.svg';
      case PremiumIconName.hikingWater:
        return 'hiking_water.svg';
      case PremiumIconName.hikingTicketFill:
        return 'hiking_ticket_fill.svg';
      case PremiumIconName.hikingWallet:
        return 'hiking_wallet.svg';
      case PremiumIconName.hikingStarFill:
        return 'hiking_star_fill.svg';
      case PremiumIconName.hikingMountains:
        return 'hiking_mountains.svg';
      case PremiumIconName.hikingRoute:
        return 'hiking_route.svg';
      case PremiumIconName.hikingGps:
        return 'hiking_gps.svg';
      case PremiumIconName.hikingWeather:
        return 'hiking_weather.svg';
      case PremiumIconName.hikingGuide:
        return 'hiking_guide.svg';
      case PremiumIconName.hikingPorter:
        return 'hiking_porter.svg';
      case PremiumIconName.hikingQrTicket:
        return 'hiking_qr_ticket.svg';
      case PremiumIconName.hikingReceipt:
        return 'hiking_receipt.svg';
      case PremiumIconName.hikingWhatsapp:
        return 'hiking_whatsapp.svg';
      case PremiumIconName.hikingSignOut:
        return 'hiking_sign_out.svg';
      case PremiumIconName.hikingExplore:
        return 'hiking_explore.svg';
      case PremiumIconName.hikingFilter:
        return 'hiking_filter.svg';
      case PremiumIconName.hikingShare:
        return 'hiking_share.svg';
    }
  }
}

class PremiumIcon extends StatelessWidget {
  final PremiumIconName icon;
  final double size;
  final Color color;
  final double? strokeWidth;

  const PremiumIcon({
    super.key,
    required this.icon,
    this.size = 24,
    this.color = const Color(0xFF2E7D32),
    this.strokeWidth,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox.square(
      dimension: size,
      child: SvgPicture.asset(
        icon.assetPath,
        width: size,
        height: size,
        colorFilter: ColorFilter.mode(color, BlendMode.srcIn),
        fit: BoxFit.contain,
      ),
    );
  }
}
