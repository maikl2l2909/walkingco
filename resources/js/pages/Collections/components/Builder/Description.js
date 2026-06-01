import React from 'react';
import PropTypes from 'prop-types';
import {
  TextField,
  TextStyle,
} from '@shopify/polaris';
import CKEditor from '@ckeditor/ckeditor5-react';
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';

const Description = ({description, onDescriptionChange, title}) => {
  return (
    <div className="collection-description">
      <div style={{marginBottom: '1rem'}}>
        <TextStyle variation="strong">{title}</TextStyle>
      </div>
      <CKEditor
        id="description"
        editor={ ClassicEditor }
        data={ description }
        onChange={ ( event, editor ) => {
          onDescriptionChange(editor.getData());
        } }
      />
    </div>
  );
};

Description.defaultProps = {
  description: ''
};

Description.propTypes = {
  description: PropTypes.string.isRequired,
  onDescriptionChange: PropTypes.func.isRequired
};

export default Description;