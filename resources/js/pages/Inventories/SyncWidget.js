import React from 'react';
import {
  Banner,
  CalloutCard,
  Card,
  Spinner
} from "@shopify/polaris";

function SyncWidget({title, startSync, syncStatus, message, handleMessage, bannerType, loader}) {
  return (
    <Card>
      <Card.Section title="Synchronize data" />
      <Card.Section>
        <div className="sync-widget-content">
          { loader ? <span className="loader"><Spinner size="large" color="teal"/></span> : null }
          <CalloutCard
            title={title}
            illustration="/images/sync.png"
            primaryAction={{
              content: 'Start sync',
              onAction: () => startSync(),
            }}
          >
          </CalloutCard>

          {syncStatus ? <div className="sync-banner"><Banner
            title={message}
            status={bannerType}
            onDismiss={() => {
              handleMessage(false);
            }}
          /></div> : null}
        </div>
      </Card.Section>
    </Card>
  );
}

export default SyncWidget;