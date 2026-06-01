import React from 'react';
import PropTypes from 'prop-types';
import {
  TextField,
  TextStyle,
} from '@shopify/polaris';

const Url = ({title, onTitleChange}) => {
  return (
    <div className="collection-title">
      <TextStyle variation="strong">Collection Title:</TextStyle>
      <TextField
        id="title"
        type="text"
        value={title}
        label=""
        onChange={(value, id) => onTitleChange(value, id, event)}
      />
    </div>
  );
};

Url.defaultProps = {
  title: '',
};

Url.propTypes = {
  title: PropTypes.string.isRequired,
  onTitleChange: PropTypes.func.isRequired
};

export default Url;