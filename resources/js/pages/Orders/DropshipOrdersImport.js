import React, {useState} from 'react';
import {Button, Card, FormLayout, Layout, TextField} from "@shopify/polaris";
import {withRouter} from "react-router-dom";
import {showMessage} from "../../utils";

const DropshipOrdersImport = ({api}) => {
  const [orders, handleOrdersChange] = useState('');

  const startImport = () => {
    api.post('/api/dropship-orders/import', {orders}, (err, res) => {
      if (!err) {
        handleOrdersChange('');
        showMessage('Success', 'Orders imported', 'success', );
      } else {
        showMessage('Error', 'Orders import failed. Error: ' + err.error, 'error', 25000);
      }
    });
  };

  return (<Layout>
    <Layout.AnnotatedSection
      title="Order numbers"
      description="Comma separated order numbers."
    >
      <Card sectioned>
        <FormLayout>
          <TextField value={orders} label="Order numbers" placeholder="#WK-1212,#WK-1111" onChange={(value) => {handleOrdersChange(value)}} />
        </FormLayout>
      </Card>
    </Layout.AnnotatedSection>
    <Layout.AnnotatedSection>
        <Button onClick={startImport} primary>Import</Button>
    </Layout.AnnotatedSection>
  </Layout>);
};

export default withRouter(DropshipOrdersImport);