import React from "react";
import PropTypes from 'prop-types';
import {
  Button,
  Icon
} from "@shopify/polaris";
import {
  ViewMajorMonotone
} from '@shopify/polaris-icons';

const Heading = ({title, url, isCollectionExist, onSync, onSave}) => {
  return (
    <div className="collection-heading">
      <div>
        <div>
          <a href="/a/collection"><i className="fa fa-angle-double-left"/> Back to all collections</a>
        </div>
        {isCollectionExist ? (<a target="_blank" href={url}><div style={{display: 'flex', alignItems: 'center', marginTop: '1em', cursor:'pointer'}}>
          <Icon source={ViewMajorMonotone} /> View
        </div></a>) : null}
      </div>
      <div className="heading-actions">
        {isCollectionExist ? (<Button onClick={onSync}>Sync with Shopify</Button>) : null}
        <span className="btn-wrapper">
          <Button onClick={onSave}>Save</Button>
        </span>
      </div>
    </div>
  );
};

Heading.defaultProps = {
  title: '',
};

Heading.propTypes = {
  title: PropTypes.string.isRequired,
  isCollectionExist: PropTypes.bool.isRequired,
  onSync: PropTypes.func.isRequired,
  onSave: PropTypes.func.isRequired,
};

export default Heading;

