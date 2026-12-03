if(typeof(ss) == 'undefined' || typeof(ss.i18n) == 'undefined') {
    console.error('Class ss.i18n not defined');
} else {
    ss.i18n.addDictionary('de', {
        'Analytics.DailyHits': 'Seitenaufrufe',
        'Analytics.UniqueHits': 'Besuche',
        'Analytics.Hits': 'Aufrufe',
        'Analytics.BrowserShare': 'Anteil',
        'Analytics.Pages': 'Seiten',
        'Analytics.URLs': 'URLs',
        'Analytics.Views': 'Seitenaufrufe',
        'Analytics.Visits': 'Besuche',
        'Analytics.PagesPerVisit': 'Seiten pro Besuch',
        'Analytics.ComparedTo': 'ggü. den {days} Tagen davor',
        'Analytics.NoComparison': 'Keine Daten für die {days} Tage davor',
        'Analytics.AllTime': 'Gesamter Zeitraum'
    });
}