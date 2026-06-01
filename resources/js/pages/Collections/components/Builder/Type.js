import React from 'react';
import PropTypes from 'prop-types';
import {
  RadioButton,
  Stack,
  TextStyle,
} from '@shopify/polaris';

const Type = ({type, onTypeChange}) => {
  return (
    <div className="collection-type">
      <TextStyle variation="strong">Collection Type:</TextStyle>
      <Stack>
        <span className="text-regular">I would like to:</span>
        <RadioButton
          label="use rules to populate products"
          id="auto"
          name="type"
          checked={type === 'auto'}
          onChange={(value, id) => onTypeChange(value, id, event)}
        />
        <RadioButton
          label="choose products myself"
          id="manually"
          name="type"
          checked={type === 'manually'}
          onChange={(value, id) => onTypeChange(value, id, event)}
        />
      </Stack>
    </div>
  );
};

Type.propTypes = {
  type: PropTypes.string.isRequired,
  onTypeChange: PropTypes.func.isRequired
};

export default Type;