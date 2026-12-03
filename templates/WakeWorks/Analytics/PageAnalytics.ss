<div class="page-analytics">
    <p class="page-analytics__intro">
        <%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.INTRO 'Last {days} days, compared to the {days} days before.' days=$Days %>
    </p>
    <div class="page-analytics__tiles">
        <% loop $Tiles %>
            <div class="page-analytics__tile"<% if $Help %> title="$Help.ATT"<% end_if %>>
                <div class="page-analytics__label">$Label</div>
                <div class="page-analytics__value">$Value</div>
                <div class="page-analytics__comparison">
                    <% if $HasDelta %>
                        <span class="page-analytics__delta page-analytics__delta--$DeltaDirection">$Delta</span>
                    <% else %>
                        <%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.NO_COMPARISON 'No data for the period before' %>
                    <% end_if %>
                </div>
            </div>
        <% end_loop %>
    </div>
    <% if $HasViews %>
        <div class="page-analytics__chart">
            <div class="page-analytics__label">
                <%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.DAILY 'Page views per day (max. {max})' max=$MaxPerDay %>
            </div>
            <svg class="page-analytics__sparkline" viewBox="0 0 $SparklineWidth $SparklineHeight" preserveAspectRatio="none" role="img" aria-hidden="true">
                <polygon points="$Sparkline.Area" />
                <polyline points="$Sparkline.Line" />
            </svg>
            <div class="page-analytics__axis">
                <span>$FirstDay</span>
                <span><%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.TODAY 'today' %></span>
            </div>
        </div>
    <% else %>
        <p class="page-analytics__empty">
            <%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.NO_VIEWS 'No page views in this period.' %>
        </p>
    <% end_if %>
    <p>
        <a href="$AnalyticsLink" class="btn btn-outline-secondary font-icon-chart-pie">
            <%t WakeWorks\\Analytics\\Extensions\\PageAnalyticsExtension.OPEN_PANEL 'Open statistics' %>
        </a>
    </p>
</div>
