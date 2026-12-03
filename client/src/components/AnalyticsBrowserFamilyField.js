import fieldHolder from 'components/FieldHolder/FieldHolder';
import withDateRange from 'lib/withDateRange';
import { AnalyticsBrowserChart } from 'components/AnalyticsBrowserField';

// Same bar chart as the browser field, fed with browser families
export default fieldHolder(withDateRange(AnalyticsBrowserChart, 'AnalyticsBrowserFamilyField'));
