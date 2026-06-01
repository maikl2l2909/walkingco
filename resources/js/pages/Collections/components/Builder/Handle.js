import React from 'react';
import PropTypes from 'prop-types';
import {
  TextField,
  TextStyle,
} from '@shopify/polaris';

const Handle = ({handle, onHandleChange}) => {
  return (
    <div className="collection-url">
      <div style={{marginBottom: '1rem'}}>
        <TextStyle variation="strong">Collection handle:</TextStyle>
      </div>
      <TextField
        label=""
        id="handle"
        value={handle}
        placeholder="collection handle"
        onChange={(value, id) => onHandleChange(value, id, event)}
      />
    </div>
  );
};

Handle.defaultProps = {
  handle: '',
};

Handle.propTypes = {
  handle: PropTypes.string.isRequired,
  onHandleChange: PropTypes.func.isRequired
};

export default Handle;