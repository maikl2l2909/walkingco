import React from 'react';
import { Modal } from '@shopify/polaris';

const EditCustomerInfo = ({active, component, onSave, handleChange}) => {
  return (
    <Modal
      open={active}
      onClose={handleChange}
      title="Edit customer info"
      primaryAction={{
        content: 'Save',
        onAction: onSave,
      }}
      secondaryActions={[
        {
          content: 'Cancel',
          onAction: handleChange,
        },
      ]}
    >
      <Modal.Section>
        <div className="edit-customer-info">
          {component}
        </div>
      </Modal.Section>
    </Modal>
  );
};

export default EditCustomerInfo;