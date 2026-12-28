import 'package:timezone/data/latest.dart' as data;
import 'package:timezone/timezone.dart' as tz;

final _billingCalendar = _loadBillingCalendar();

tz.Location _loadBillingCalendar() {
  if (!tz.timeZoneDatabase.isInitialized) data.initializeTimeZones();
  return tz.getLocation('Europe/Istanbul');
}

final _workspaceDate = RegExp(
  r'^(\d{4})-(\d{2})-(\d{2})'
  r'(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d{1,6})?)?'
  r'(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d))?$',
);

/// A civil day is already final. Only zoned instants need the billing calendar.
String? formatWorkspaceDate(Object? value) {
  if (value is! String || value.length > 32) return null;
  final match = _workspaceDate.firstMatch(value);
  if (match == null) return null;
  final year = int.parse(match[1]!);
  final month = int.parse(match[2]!);
  final day = int.parse(match[3]!);
  // DateTime.parse silently normalizes impossible dates such as February 30.
  final civil = DateTime.utc(year, month, day);
  if (year == 0 ||
      civil.year != year ||
      civil.month != month ||
      civil.day != day) {
    return null;
  }
  final date = value.length == 10
      ? civil
      : tz.TZDateTime.from(DateTime.parse(value), _billingCalendar);
  if (date.year < 1 || date.year > 9999) return null;
  return [
    date.day.toString().padLeft(2, '0'),
    date.month.toString().padLeft(2, '0'),
    date.year.toString().padLeft(4, '0'),
  ].join('.');
}
