import fieldHolder from 'components/FieldHolder/FieldHolder';
import withDateRange from 'lib/withDateRange';
import { AnalyticsBrowserChart } from 'components/AnalyticsBrowserField';

// Share bar chart (same as browsers), fed with referrer domains
export default fieldHolder(withDateRange(AnalyticsBrowserChart, 'AnalyticsReferrerField'));
