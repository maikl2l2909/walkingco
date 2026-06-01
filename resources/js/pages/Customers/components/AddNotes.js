import React from 'react';
import PropTypes from 'prop-types';
import {
  Card,
  FormLayout,
  TextField,
} from '@shopify/polaris';

const AddNotes = ({notes, handleNotesChange}) => {
  return (
    <Card sectioned>
      <FormLayout>
        <TextField
          label="Notes"
          value={notes}
          name="notes"
          onChange={(value) => handleNotesChange(value, event)}
          multiline={10}
        />
      </FormLayout>
    </Card>
  );
};

AddNotes.propTypes = {
  notes: PropTypes.any,
  handleNotesChange: PropTypes.func.isRequired,
};

export default AddNotes;